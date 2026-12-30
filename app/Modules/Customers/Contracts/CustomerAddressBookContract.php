<?php

namespace App\Modules\Customers\Contracts;

use App\Modules\Customers\Models\Customer;
use App\Modules\Customers\Models\CustomerAddress;
use Illuminate\Support\Collection;

interface CustomerAddressBookContract
{
    /**
     * @return Collection<int, CustomerAddress>
     */
    public function forCustomer(Customer $customer): Collection;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function create(Customer $customer, array $payload): CustomerAddress;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function update(Customer $customer, CustomerAddress $address, array $payload): CustomerAddress;

    public function delete(Customer $customer, CustomerAddress $address): void;
}
