<?php

namespace App\Modules\Tax\Services;

use App\Modules\Tax\Contracts\TaxClassRepositoryContract;
use App\Modules\Tax\Models\TaxClass;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class TaxClassService implements TaxClassRepositoryContract
{
    public function paginate(?string $search = null, int $perPage = 20): LengthAwarePaginator
    {
        return TaxClass::query()
            ->withCount('rates')
            ->when($search, function ($query) use ($search) {
                $term = '%'.$search.'%';
                $query->where(function ($inner) use ($term) {
                    $inner->where('name', 'like', $term)->orWhere('code', 'like', $term);
                });
            })
            ->orderBy('name')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function allActive(): Collection
    {
        return TaxClass::query()->active()->orderBy('name')->get();
    }

    public function create(array $attributes): TaxClass
    {
        $attributes['code'] = Str::slug((string) ($attributes['code'] ?? $attributes['name'] ?? 'standard'));
        $attributes['is_active'] = (bool) ($attributes['is_active'] ?? true);

        return TaxClass::query()->create($attributes);
    }

    public function update(TaxClass $taxClass, array $attributes): TaxClass
    {
        if (array_key_exists('code', $attributes)) {
            $attributes['code'] = Str::slug((string) $attributes['code']);
        }
        if (array_key_exists('is_active', $attributes)) {
            $attributes['is_active'] = (bool) $attributes['is_active'];
        }

        $taxClass->fill($attributes)->save();

        return $taxClass->fresh();
    }

    public function delete(TaxClass $taxClass): void
    {
        $taxClass->delete();
    }
}
