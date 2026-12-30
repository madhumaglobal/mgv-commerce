<?php

namespace App\Modules\Catalog\Services;

use App\Core\Support\UniqueSlugGenerator;
use App\Modules\Catalog\Contracts\AttributeRepositoryContract;
use App\Modules\Catalog\Enums\AttributeType;
use App\Modules\Catalog\Models\Attribute;
use App\Modules\Catalog\Models\AttributeValue;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AttributeService implements AttributeRepositoryContract
{
    public function __construct(
        private readonly UniqueSlugGenerator $slugs,
    ) {}

    public function find(string $id): ?Attribute
    {
        return Attribute::query()->find($id);
    }

    public function allOrdered(bool $activeOnly = false): Collection
    {
        return Attribute::query()
            ->when($activeOnly, fn ($q) => $q->active())
            ->ordered()
            ->get();
    }

    public function paginate(?string $search = null, ?string $type = null, int $perPage = 20): LengthAwarePaginator
    {
        return Attribute::query()
            ->withCount('values')
            ->when($search, function ($query) use ($search) {
                $term = '%'.$search.'%';
                $query->where(function ($inner) use ($term) {
                    $inner->where('name', 'like', $term)
                        ->orWhere('slug', 'like', $term)
                        ->orWhere('code', 'like', $term);
                });
            })
            ->when($type, fn ($q) => $q->where('type', $type))
            ->ordered()
            ->paginate($perPage)
            ->withQueryString();
    }

    public function create(array $attributes): Attribute
    {
        return DB::transaction(function () use ($attributes) {
            $type = AttributeType::from($attributes['type']);

            $code = Str::snake($attributes['code'] ?? $attributes['name']);
            $code = preg_replace('/[^a-z0-9_]+/', '_', strtolower($code)) ?: 'attribute';

            return Attribute::query()->create([
                'name' => $attributes['name'],
                'slug' => $this->slugs->generate(Attribute::class, $attributes['slug'] ?? $attributes['name']),
                'code' => $this->uniqueCode($code),
                'type' => $type,
                'description' => $attributes['description'] ?? null,
                'is_filterable' => (bool) ($attributes['is_filterable'] ?? true),
                'is_active' => (bool) ($attributes['is_active'] ?? true),
                'sort_order' => (int) ($attributes['sort_order'] ?? 0),
            ]);
        });
    }

    public function update(Attribute $attribute, array $attributes): Attribute
    {
        return DB::transaction(function () use ($attribute, $attributes) {
            if (isset($attributes['type']) && $attributes['type'] !== $attribute->type->value) {
                if ($attribute->values()->exists() || $attribute->productValues()->exists()) {
                    throw ValidationException::withMessages([
                        'type' => 'Attribute type cannot change after values are assigned.',
                    ]);
                }
                $attribute->type = AttributeType::from($attributes['type']);
            }

            if (array_key_exists('name', $attributes) || array_key_exists('slug', $attributes)) {
                $attribute->slug = $this->slugs->generate(
                    Attribute::class,
                    $attributes['slug'] ?? ($attributes['name'] ?? $attribute->name),
                    $attribute->id
                );
            }

            if (array_key_exists('name', $attributes)) {
                $attribute->name = $attributes['name'];
            }

            if (array_key_exists('code', $attributes) && $attributes['code'] !== $attribute->code) {
                $code = Str::snake((string) $attributes['code']);
                $code = preg_replace('/[^a-z0-9_]+/', '_', strtolower($code)) ?: $attribute->code;
                $attribute->code = $this->uniqueCode($code, $attribute->id);
            }

            if (array_key_exists('description', $attributes)) {
                $attribute->description = $attributes['description'];
            }

            if (array_key_exists('is_filterable', $attributes)) {
                $attribute->is_filterable = (bool) $attributes['is_filterable'];
            }

            if (array_key_exists('is_active', $attributes)) {
                $attribute->is_active = (bool) $attributes['is_active'];
            }

            if (array_key_exists('sort_order', $attributes)) {
                $attribute->sort_order = (int) $attributes['sort_order'];
            }

            $attribute->save();

            return $attribute->fresh();
        });
    }

    public function delete(Attribute $attribute): void
    {
        $attribute->delete();
    }

    public function createValue(Attribute $attribute, array $data): AttributeValue
    {
        if (! $attribute->type->usesPredefinedValues()) {
            throw ValidationException::withMessages([
                'attribute' => 'Only select and color attributes support predefined values.',
            ]);
        }

        $value = $this->normalizeValueToken($attribute->type, $data['value'] ?? $data['label']);

        return $attribute->values()->create([
            'label' => $data['label'],
            'value' => $value,
            'is_active' => (bool) ($data['is_active'] ?? true),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);
    }

    public function updateValue(AttributeValue $value, array $data): AttributeValue
    {
        $attribute = $value->attribute;

        if (array_key_exists('label', $data)) {
            $value->label = $data['label'];
        }

        if (array_key_exists('value', $data)) {
            $value->value = $this->normalizeValueToken($attribute->type, $data['value']);
        }

        if (array_key_exists('is_active', $data)) {
            $value->is_active = (bool) $data['is_active'];
        }

        if (array_key_exists('sort_order', $data)) {
            $value->sort_order = (int) $data['sort_order'];
        }

        $value->save();

        return $value->fresh();
    }

    public function deleteValue(AttributeValue $value): void
    {
        $value->delete();
    }

    private function uniqueCode(string $code, ?string $ignoreId = null): string
    {
        $base = $code;
        $suffix = 2;
        $candidate = $base;

        while (
            Attribute::query()
                ->where('code', $candidate)
                ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
                ->exists()
        ) {
            $candidate = $base.'_'.$suffix;
            $suffix++;
        }

        return $candidate;
    }

    private function normalizeValueToken(AttributeType $type, mixed $raw): string
    {
        $value = trim((string) $raw);

        if ($value === '') {
            throw ValidationException::withMessages(['value' => 'Value is required.']);
        }

        if ($type === AttributeType::Color) {
            if (preg_match('/^#?[0-9A-Fa-f]{3,8}$/', $value)) {
                return str_starts_with($value, '#') ? strtoupper($value) : '#'.strtoupper($value);
            }

            return Str::slug($value);
        }

        return Str::slug($value) ?: $value;
    }
}
