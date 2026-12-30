<?php

namespace App\Modules\Customers\Contracts;

use App\Modules\Customers\Models\Customer;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface CustomerRepositoryContract
{
    /**
     * @param  array{q?: string|null, status?: string|null, group_id?: int|string|null, verified?: string|null}  $filters
     */
    public function paginate(array $filters = [], int $perPage = 25): LengthAwarePaginator;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function create(array $payload): Customer;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function update(Customer $customer, array $payload): Customer;

    public function anonymize(Customer $customer): Customer;
}
