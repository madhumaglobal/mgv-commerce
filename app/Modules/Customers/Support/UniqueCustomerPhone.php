<?php

namespace App\Modules\Customers\Support;

use App\Modules\Customers\Models\Customer;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class UniqueCustomerPhone implements ValidationRule
{
    public function __construct(
        private readonly ?int $ignoreCustomerId = null,
        private readonly bool $mustBeUnique = true,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || trim($value) === '') {
            return;
        }

        $key = CustomerContactNormalizer::phoneKey($value);

        if ($key === null) {
            $fail('Enter a valid mobile number.');

            return;
        }

        if (! $this->mustBeUnique) {
            return;
        }

        $query = Customer::withTrashed()->where('phone_normalized', $key);

        if ($this->ignoreCustomerId) {
            $query->where('id', '!=', $this->ignoreCustomerId);
        }

        if ($query->exists()) {
            $fail('A customer with this mobile number already exists.');
        }
    }
}
