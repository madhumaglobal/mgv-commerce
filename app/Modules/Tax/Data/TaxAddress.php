<?php

namespace App\Modules\Tax\Data;

final class TaxAddress
{
    public function __construct(
        public readonly ?string $countryCode = null,
        public readonly ?string $stateCode = null,
    ) {}
}
