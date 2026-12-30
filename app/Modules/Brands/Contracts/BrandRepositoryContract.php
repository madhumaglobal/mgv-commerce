<?php

namespace App\Modules\Brands\Contracts;

use App\Modules\Brands\Models\Brand;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface BrandRepositoryContract
{
    public function find(string $id): ?Brand;

    /**
     * @return Collection<int, Brand>
     */
    public function allOrdered(bool $activeOnly = false): Collection;

    public function paginate(?string $search = null, int $perPage = 20): LengthAwarePaginator;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Brand;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Brand $brand, array $attributes): Brand;

    public function delete(Brand $brand): void;
}
