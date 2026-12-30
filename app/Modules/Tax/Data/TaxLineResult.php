<?php

namespace App\Modules\Tax\Data;

final class TaxLineResult
{
    public function __construct(
        public readonly string $taxClassCode,
        public readonly string $label,
        public readonly string $rate,
        public readonly string $taxableAmount,
        public readonly string $taxAmount,
        public readonly ?string $countryCode,
        public readonly ?string $stateCode,
        public readonly ?string $taxRateId = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'tax_class_code' => $this->taxClassCode,
            'label' => $this->label,
            'rate' => $this->rate,
            'taxable_amount' => $this->taxableAmount,
            'tax_amount' => $this->taxAmount,
            'country_code' => $this->countryCode,
            'state_code' => $this->stateCode,
            'tax_rate_id' => $this->taxRateId,
        ];
    }
}
