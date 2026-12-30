<?php

namespace App\Modules\Tax\Contracts;

use App\Modules\Tax\Models\TaxClass;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface TaxClassRepositoryContract
{
    public function paginate(?string $search = null, int $perPage = 20): LengthAwarePaginator;

    public function allActive(): Collection;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): TaxClass;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(TaxClass $taxClass, array $attributes): TaxClass;

    public function delete(TaxClass $taxClass): void;
}
