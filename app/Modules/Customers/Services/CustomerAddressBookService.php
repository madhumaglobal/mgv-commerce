<?php

namespace App\Modules\Customers\Services;

use App\Modules\Customers\Contracts\CustomerAddressBookContract;
use App\Modules\Customers\Exceptions\CustomerException;
use App\Modules\Customers\Models\Customer;
use App\Modules\Customers\Models\CustomerAddress;
use App\Modules\Customers\Support\CustomerContactNormalizer;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CustomerAddressBookService implements CustomerAddressBookContract
{
    public function forCustomer(Customer $customer): Collection
    {
        return $customer->addresses()
            ->orderByDesc('is_default_billing')
            ->orderByDesc('is_default_shipping')
            ->orderBy('name')
            ->get();
    }

    public function create(Customer $customer, array $payload): CustomerAddress
    {
        return DB::transaction(function () use ($customer, $payload) {
            $data = CustomerContactNormalizer::address($payload);

            if ($customer->addresses()->count() === 0) {
                $data['is_default_billing'] = true;
                $data['is_default_shipping'] = true;
            }

            $address = $customer->addresses()->create($data);
            $this->syncDefaults($customer, $address, $data);

            return $address->fresh() ?? $address;
        });
    }

    public function update(Customer $customer, CustomerAddress $address, array $payload): CustomerAddress
    {
        $this->assertOwns($customer, $address);

        return DB::transaction(function () use ($customer, $address, $payload) {
            $data = CustomerContactNormalizer::address($payload);
            $address->fill($data)->save();
            $this->syncDefaults($customer, $address, $data);

            return $address->fresh() ?? $address;
        });
    }

    public function delete(Customer $customer, CustomerAddress $address): void
    {
        $this->assertOwns($customer, $address);

        DB::transaction(function () use ($customer, $address) {
            $wasBilling = $address->is_default_billing;
            $wasShipping = $address->is_default_shipping;
            $address->delete();

            if ($wasBilling) {
                $next = $customer->addresses()->orderBy('id')->first();
                if ($next) {
                    $next->forceFill(['is_default_billing' => true])->save();
                }
            }

            if ($wasShipping) {
                $next = $customer->addresses()->orderBy('id')->first();
                if ($next) {
                    $next->forceFill(['is_default_shipping' => true])->save();
                }
            }
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function syncDefaults(Customer $customer, CustomerAddress $address, array $data): void
    {
        if ($data['is_default_billing']) {
            $customer->addresses()
                ->whereKeyNot($address->id)
                ->update(['is_default_billing' => false]);
            $address->forceFill(['is_default_billing' => true])->save();
        }

        if ($data['is_default_shipping']) {
            $customer->addresses()
                ->whereKeyNot($address->id)
                ->update(['is_default_shipping' => false]);
            $address->forceFill(['is_default_shipping' => true])->save();
        }
    }

    private function assertOwns(Customer $customer, CustomerAddress $address): void
    {
        if ((int) $address->customer_id !== (int) $customer->id) {
            throw new CustomerException('Address not found for this customer.');
        }
    }
}
