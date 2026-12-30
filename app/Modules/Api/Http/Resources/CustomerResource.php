<?php

namespace App\Modules\Api\Http\Resources;

use App\Modules\Customers\Models\Customer;
use App\Modules\Customers\Models\CustomerAddress;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Customer
 */
class CustomerResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return array_merge($this->resource->toPublicArray(), [
            'is_active' => $this->isActive(),
            'addresses' => $this->whenLoaded('addresses', fn () => $this->addresses->map(
                fn (CustomerAddress $address) => $this->addressPayload($address),
            )->values()->all()),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function addressPayload(CustomerAddress $address): array
    {
        return [
            'id' => $address->id,
            'name' => $address->name,
            'lines' => array_values(array_filter([
                $address->line1,
                $address->line2,
            ])),
            'city' => $address->city,
            'state' => $address->state,
            'postal_code' => $address->postal_code,
            'country' => $address->country_code,
            'is_default_billing' => (bool) $address->is_default_billing,
            'is_default_shipping' => (bool) $address->is_default_shipping,
        ];
    }
}
