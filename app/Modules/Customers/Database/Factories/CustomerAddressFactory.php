<?php

namespace App\Modules\Customers\Database\Factories;

use App\Modules\Customers\Models\Customer;
use App\Modules\Customers\Models\CustomerAddress;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CustomerAddress>
 */
class CustomerAddressFactory extends Factory
{
    protected $model = CustomerAddress::class;

    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'label' => fake()->randomElement(['Home', 'Work', 'Other']),
            'name' => fake()->name(),
            'phone' => fake()->numerify('+1 ###-###-####'),
            'company' => null,
            'line1' => fake()->streetAddress(),
            'line2' => null,
            'city' => fake()->city(),
            'state' => fake()->stateAbbr(),
            'postal_code' => fake()->postcode(),
            'country_code' => 'US',
            'is_default_billing' => false,
            'is_default_shipping' => false,
        ];
    }

    public function defaultBilling(): static
    {
        return $this->state(fn () => ['is_default_billing' => true]);
    }

    public function defaultShipping(): static
    {
        return $this->state(fn () => ['is_default_shipping' => true]);
    }
}
