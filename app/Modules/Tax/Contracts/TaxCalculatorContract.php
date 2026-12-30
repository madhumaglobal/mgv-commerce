<?php

namespace App\Modules\Tax\Contracts;

use App\Modules\Tax\Data\TaxAddress;
use App\Modules\Tax\Data\TaxBreakdown;

interface TaxCalculatorContract
{
    /**
     * Calculate tax for cart/checkout lines using administrator-configured rates.
     *
     * @param  list<array{taxable_amount: string, tax_class?: string|null}>  $lines
     */
    public function calculate(array $lines, ?TaxAddress $address = null): TaxBreakdown;
}
