<?php

namespace App\Modules\Payments\Exceptions;

use RuntimeException;

class PaymentGatewayNotFoundException extends RuntimeException
{
    public static function forIdentifier(string $identifier): self
    {
        return new self("Payment gateway [{$identifier}] is not registered.");
    }
}
