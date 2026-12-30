<?php

namespace App\Modules\Tax\Contracts;

use App\Modules\Tax\Models\TaxRate;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface TaxRateRepositoryContract
{
    public function paginate(?string $search = null, ?string $taxClassId = null, int $perPage = 20): LengthAwarePaginator;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): TaxRate;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(TaxRate $taxRate, array $attributes): TaxRate;

    public function delete(TaxRate $taxRate): void;
}
