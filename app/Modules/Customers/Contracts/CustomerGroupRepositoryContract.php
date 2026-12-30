<?php

namespace App\Modules\Customers\Contracts;

use App\Modules\Customers\Models\CustomerGroup;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface CustomerGroupRepositoryContract
{
    public function paginate(?string $q = null, int $perPage = 25): LengthAwarePaginator;

    /**
     * @return Collection<int, CustomerGroup>
     */
    public function activeOptions(): Collection;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function create(array $payload): CustomerGroup;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function update(CustomerGroup $group, array $payload): CustomerGroup;

    public function delete(CustomerGroup $group): void;
}
