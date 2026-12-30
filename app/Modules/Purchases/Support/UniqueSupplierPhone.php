<?php

namespace App\Modules\Purchases\Support;

use App\Modules\Customers\Support\CustomerContactNormalizer;
use App\Modules\Purchases\Models\Supplier;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class UniqueSupplierPhone implements ValidationRule
{
    public function __construct(
        private readonly ?string $ignoreSupplierId = null,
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

        $taken = Supplier::query()
            ->where('phone_normalized', $key)
            ->when($this->ignoreSupplierId, fn ($query) => $query->whereKeyNot($this->ignoreSupplierId))
            ->exists();

        if ($taken) {
            $fail('A supplier with this mobile number already exists.');
        }
    }
}
