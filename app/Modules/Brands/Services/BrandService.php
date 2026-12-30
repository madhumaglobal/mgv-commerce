<?php

namespace App\Modules\Brands\Services;

use App\Core\Support\UniqueSlugGenerator;
use App\Modules\Brands\Contracts\BrandRepositoryContract;
use App\Modules\Brands\Models\Brand;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class BrandService implements BrandRepositoryContract
{
    public function __construct(
        private readonly UniqueSlugGenerator $slugs,
    ) {}

    public function find(string $id): ?Brand
    {
        return Brand::query()->find($id);
    }

    public function allOrdered(bool $activeOnly = false): Collection
    {
        return Brand::query()
            ->when($activeOnly, fn ($q) => $q->active())
            ->ordered()
            ->get();
    }

    public function paginate(?string $search = null, int $perPage = 20): LengthAwarePaginator
    {
        return Brand::query()
            ->when($search, function ($query) use ($search) {
                $term = '%'.$search.'%';
                $query->where(function ($inner) use ($term) {
                    $inner->where('name', 'like', $term)
                        ->orWhere('slug', 'like', $term);
                });
            })
            ->ordered()
            ->paginate($perPage)
            ->withQueryString();
    }

    public function create(array $attributes): Brand
    {
        return DB::transaction(function () use ($attributes) {
            if (isset($attributes['image']) && $attributes['image']) {
                $attributes['image_path'] = $attributes['image']->store('brands', 'public');
            }
            unset($attributes['image'], $attributes['remove_image']);

            $attributes['slug'] = $this->slugs->generate(
                Brand::class,
                $attributes['slug'] ?? $attributes['name']
            );
            $attributes['is_active'] = (bool) ($attributes['is_active'] ?? true);
            $attributes['sort_order'] = (int) ($attributes['sort_order'] ?? 0);

            return Brand::query()->create($attributes);
        });
    }

    public function update(Brand $brand, array $attributes): Brand
    {
        return DB::transaction(function () use ($brand, $attributes) {
            if (! empty($attributes['remove_image'])) {
                $this->deleteImage($brand->image_path);
                $attributes['image_path'] = null;
            }
            unset($attributes['remove_image']);

            if (isset($attributes['image']) && $attributes['image']) {
                $this->deleteImage($brand->image_path);
                $attributes['image_path'] = $attributes['image']->store('brands', 'public');
            }
            unset($attributes['image']);

            if (array_key_exists('slug', $attributes) || array_key_exists('name', $attributes)) {
                $attributes['slug'] = $this->slugs->generate(
                    Brand::class,
                    $attributes['slug'] ?? ($attributes['name'] ?? $brand->name),
                    $brand->id
                );
            }

            if (array_key_exists('is_active', $attributes)) {
                $attributes['is_active'] = (bool) $attributes['is_active'];
            }

            if (array_key_exists('sort_order', $attributes)) {
                $attributes['sort_order'] = (int) $attributes['sort_order'];
            }

            $brand->fill($attributes);
            $brand->save();

            return $brand->fresh();
        });
    }

    public function delete(Brand $brand): void
    {
        $this->deleteImage($brand->image_path);
        $brand->delete();
    }

    private function deleteImage(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
