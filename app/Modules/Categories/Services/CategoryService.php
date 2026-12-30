<?php

namespace App\Modules\Categories\Services;

use App\Core\Support\UniqueSlugGenerator;
use App\Modules\Categories\Contracts\CategoryRepositoryContract;
use App\Modules\Categories\Exceptions\CircularCategoryException;
use App\Modules\Categories\Models\Category;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CategoryService implements CategoryRepositoryContract
{
    public function __construct(
        private readonly UniqueSlugGenerator $slugs,
    ) {}

    public function find(string $id): ?Category
    {
        return Category::query()->find($id);
    }

    public function allOrdered(): Collection
    {
        return Category::query()
            ->orderBy('path')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    public function tree(bool $activeOnly = false): array
    {
        $categories = Category::query()
            ->when($activeOnly, fn ($q) => $q->active())
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return $this->buildTree($categories);
    }

    public function flatOptions(?string $excludeId = null): array
    {
        $excludePaths = [];
        if ($excludeId) {
            $exclude = Category::query()->find($excludeId);
            if ($exclude) {
                $excludePaths[] = $exclude->path;
            }
        }

        $options = [];
        foreach ($this->allOrdered() as $category) {
            if ($excludeId && $category->id === $excludeId) {
                continue;
            }

            foreach ($excludePaths as $path) {
                if ($category->path === $path || str_starts_with($category->path, $path.'/')) {
                    continue 2;
                }
            }

            $options[] = [
                'id' => $category->id,
                'label' => str_repeat('— ', $category->depth).$category->name,
                'depth' => $category->depth,
            ];
        }

        return $options;
    }

    public function create(array $attributes): Category
    {
        return DB::transaction(function () use ($attributes) {
            $parent = $this->resolveParent($attributes['parent_id'] ?? null);
            unset($attributes['parent_id']);

            if (isset($attributes['image']) && $attributes['image']) {
                $attributes['image_path'] = $attributes['image']->store('categories', 'public');
            }
            unset($attributes['image'], $attributes['remove_image']);

            $attributes['slug'] = $this->slugs->generate(
                Category::class,
                $attributes['slug'] ?? $attributes['name']
            );
            $attributes['is_active'] = (bool) ($attributes['is_active'] ?? true);
            $attributes['sort_order'] = (int) ($attributes['sort_order'] ?? 0);
            $attributes['parent_id'] = $parent?->id;
            $attributes['depth'] = $parent ? $parent->depth + 1 : 0;
            $attributes['path'] = '';

            $category = Category::query()->create($attributes);
            $category->path = $parent ? $parent->path.'/'.$category->id : $category->id;
            $category->save();

            return $category->fresh();
        });
    }

    public function update(Category $category, array $attributes): Category
    {
        return DB::transaction(function () use ($category, $attributes) {
            $newParentId = array_key_exists('parent_id', $attributes)
                ? ($attributes['parent_id'] ?: null)
                : $category->parent_id;

            $this->assertAcyclic($category, $newParentId);

            $parent = $this->resolveParent($newParentId);
            unset($attributes['parent_id']);

            if (! empty($attributes['remove_image'])) {
                $this->deleteImage($category->image_path);
                $attributes['image_path'] = null;
            }
            unset($attributes['remove_image']);

            if (isset($attributes['image']) && $attributes['image']) {
                $this->deleteImage($category->image_path);
                $attributes['image_path'] = $attributes['image']->store('categories', 'public');
            }
            unset($attributes['image']);

            if (array_key_exists('slug', $attributes) || array_key_exists('name', $attributes)) {
                $attributes['slug'] = $this->slugs->generate(
                    Category::class,
                    $attributes['slug'] ?? ($attributes['name'] ?? $category->name),
                    $category->id
                );
            }

            if (array_key_exists('is_active', $attributes)) {
                $attributes['is_active'] = (bool) $attributes['is_active'];
            }

            if (array_key_exists('sort_order', $attributes)) {
                $attributes['sort_order'] = (int) $attributes['sort_order'];
            }

            $parentChanged = $category->parent_id !== ($parent?->id);

            $category->fill($attributes);
            $category->parent_id = $parent?->id;
            $category->depth = $parent ? $parent->depth + 1 : 0;
            $category->save();

            if ($parentChanged || $category->wasChanged('parent_id')) {
                $this->rebuildSubtreePaths($category->fresh(), $parent);
            }

            return $category->fresh();
        });
    }

    public function delete(Category $category): void
    {
        DB::transaction(function () use ($category) {
            $category->children()->update(['parent_id' => $category->parent_id]);

            if ($category->parent_id) {
                $parent = $category->parent;
                foreach ($category->children as $child) {
                    $this->rebuildSubtreePaths($child->fresh(), $parent);
                }
            } else {
                foreach ($category->children as $child) {
                    $this->rebuildSubtreePaths($child->fresh(), null);
                }
            }

            $this->deleteImage($category->image_path);
            $category->delete();
        });
    }

    public function syncAttributes(Category $category, array $attributeIds, array $config = []): void
    {
        $sync = [];
        foreach (array_values(array_unique($attributeIds)) as $index => $attributeId) {
            $item = $config[$attributeId] ?? [];
            $sync[$attributeId] = [
                'is_required' => (bool) ($item['is_required'] ?? false),
                'is_filterable' => (bool) ($item['is_filterable'] ?? true),
                'sort_order' => (int) ($item['sort_order'] ?? $index),
            ];
        }

        $category->attributes()->sync($sync);
    }

    private function resolveParent(?string $parentId): ?Category
    {
        if (! $parentId) {
            return null;
        }

        return Category::query()->findOrFail($parentId);
    }

    private function assertAcyclic(Category $category, ?string $newParentId): void
    {
        if ($newParentId === null) {
            return;
        }

        if ($newParentId === $category->id) {
            throw CircularCategoryException::forParent();
        }

        $parent = Category::query()->findOrFail($newParentId);

        if ($parent->path === $category->path || str_starts_with($parent->path, $category->path.'/')) {
            throw CircularCategoryException::forParent();
        }
    }

    private function rebuildSubtreePaths(Category $category, ?Category $parent): void
    {
        $category->parent_id = $parent?->id;
        $category->depth = $parent ? $parent->depth + 1 : 0;
        $category->path = $parent ? $parent->path.'/'.$category->id : $category->id;
        $category->save();

        foreach ($category->children()->get() as $child) {
            $this->rebuildSubtreePaths($child, $category);
        }
    }

    /**
     * @param  Collection<int, Category>  $categories
     * @return list<array<string, mixed>>
     */
    private function buildTree(Collection $categories): array
    {
        /** @var array<string, array<string, mixed>> $nodes */
        $nodes = [];
        foreach ($categories as $category) {
            $nodes[$category->id] = [
                'id' => $category->id,
                'parent_id' => $category->parent_id,
                'name' => $category->name,
                'slug' => $category->slug,
                'is_active' => $category->is_active,
                'sort_order' => $category->sort_order,
                'depth' => $category->depth,
                'children' => [],
            ];
        }

        $tree = [];
        foreach ($nodes as $id => &$node) {
            $parentId = $node['parent_id'];
            if ($parentId && isset($nodes[$parentId])) {
                $nodes[$parentId]['children'][] = &$node;
            } else {
                $tree[] = &$node;
            }
        }
        unset($node);

        return $tree;
    }

    private function deleteImage(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
