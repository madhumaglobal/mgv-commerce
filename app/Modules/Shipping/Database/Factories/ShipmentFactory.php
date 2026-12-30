<?php

namespace App\Modules\Shipping\Database\Factories;

use App\Modules\Orders\Models\Order;
use App\Modules\Shipping\Enums\ShipmentStatus;
use App\Modules\Shipping\Models\Shipment;
use App\Modules\Shipping\Providers\ManualShippingProvider;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Shipment>
 */
class ShipmentFactory extends Factory
{
    protected $model = Shipment::class;

    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'sequence' => 1,
            'shipping_method_id' => null,
            'method_name' => 'Flat rate',
            'provider_key' => ManualShippingProvider::KEY,
            'provider_name' => 'Manual',
            'amount' => '0.0000',
            'tracking_number' => null,
            'tracking_url' => null,
            'shipment_date' => null,
            'status' => ShipmentStatus::Pending,
            'shipped_at' => null,
            'delivered_at' => null,
            'notes' => null,
            'notify_customer' => false,
            'meta' => [],
        ];
    }

    public function shipped(): static
    {
        return $this->state(fn () => [
            'status' => ShipmentStatus::Shipped,
            'tracking_number' => 'TRK'.fake()->numerify('########'),
            'shipment_date' => now(),
            'shipped_at' => now(),
        ]);
    }
}
