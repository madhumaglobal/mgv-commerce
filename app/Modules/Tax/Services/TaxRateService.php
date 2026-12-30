<?php

namespace App\Modules\Tax\Services;

use App\Core\Support\Money;
use App\Modules\Tax\Contracts\TaxRateRepositoryContract;
use App\Modules\Tax\Models\TaxRate;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class TaxRateService implements TaxRateRepositoryContract
{
    public function paginate(?string $search = null, ?string $taxClassId = null, int $perPage = 20): LengthAwarePaginator
    {
        return TaxRate::query()
            ->with('taxClass:id,code,name')
            ->when($taxClassId, fn ($q) => $q->where('tax_class_id', $taxClassId))
            ->when($search, function ($query) use ($search) {
                $term = '%'.$search.'%';
                $query->where(function ($inner) use ($term) {
                    $inner->where('name', 'like', $term)
                        ->orWhere('country_code', 'like', $term)
                        ->orWhere('state_code', 'like', $term);
                });
            })
            ->orderBy('country_code')
            ->orderBy('state_code')
            ->orderByDesc('priority')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function create(array $attributes): TaxRate
    {
        return TaxRate::query()->create($this->normalize($attributes));
    }

    public function update(TaxRate $taxRate, array $attributes): TaxRate
    {
        $taxRate->fill($this->normalize($attributes))->save();

        return $taxRate->fresh('taxClass');
    }

    public function delete(TaxRate $taxRate): void
    {
        $taxRate->delete();
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function normalize(array $attributes): array
    {
        $attributes['country_code'] = strtoupper(trim((string) ($attributes['country_code'] ?? '')));
        $state = trim((string) ($attributes['state_code'] ?? ''));
        $attributes['state_code'] = $state !== '' ? strtoupper($state) : null;
        $attributes['rate'] = Money::of((string) ($attributes['rate'] ?? '0'));
        $attributes['priority'] = (int) ($attributes['priority'] ?? 0);
        $attributes['is_active'] = (bool) ($attributes['is_active'] ?? true);

        return $attributes;
    }
}
