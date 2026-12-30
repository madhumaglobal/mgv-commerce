<?php

namespace App\Modules\Orders\Database\Factories;

use App\Core\Support\Money;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Enums\PaymentMethod;
use App\Modules\Payments\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        $subtotal = Money::of('100.0000');
        $tax = Money::of('10.0000');
        $shipping = Money::of('5.0000');

        return [
            'number' => 'MGV-'.Str::upper(Str::random(8)),
            'placement_key' => (string) Str::ulid(),
            'customer_id' => null,
            'email' => 'customer@example.com',
            'phone' => null,
            'customer_name' => 'Test Customer',
            'billing_address' => [
                'name' => 'Test Customer',
                'line1' => '1 Main St',
                'line2' => null,
                'city' => 'Austin',
                'state' => 'TX',
                'postal_code' => '78701',
                'country_code' => 'US',
            ],
            'shipping_address' => [
                'name' => 'Test Customer',
                'line1' => '1 Main St',
                'line2' => null,
                'city' => 'Austin',
                'state' => 'TX',
                'postal_code' => '78701',
                'country_code' => 'US',
            ],
            'shipping_same_as_billing' => true,
            'status' => OrderStatus::Processing,
            'currency' => 'USD',
            'subtotal' => $subtotal,
            'discount_total' => Money::zero(),
            'tax_total' => $tax,
            'shipping_total' => $shipping,
            'grand_total' => Money::add($subtotal, $tax, $shipping),
            'prices_include_tax' => false,
            'tax_breakdown' => [
                'total' => $tax,
                'label' => 'Tax',
                'enabled' => true,
                'prices_include_tax' => false,
                'lines' => [[
                    'tax_class_code' => 'standard',
                    'label' => 'Frozen rate',
                    'rate' => '10.0000',
                    'taxable_amount' => $subtotal,
                    'tax_amount' => $tax,
                    'country_code' => 'US',
                    'state_code' => null,
                ]],
                'calculated_at' => now()->toIso8601String(),
            ],
            'shipping_method_id' => null,
            'shipping_method_code' => 'flat',
            'shipping_method_name' => 'Flat rate shipping',
            'shipping_snapshot' => [
                'amount' => $shipping,
                'label' => 'Flat rate shipping',
                'method_code' => 'flat',
                'calculated_at' => now()->toIso8601String(),
            ],
            'shipping_country_code' => 'US',
            'shipping_state_code' => null,
            'payment_method' => PaymentMethod::Cod,
            'payment_status' => PaymentStatus::Pending,
            'placed_at' => now(),
        ];
    }
}
