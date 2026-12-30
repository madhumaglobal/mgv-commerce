<?php

namespace App\Services\MgOne;

use RuntimeException;

class VendorSupportException extends RuntimeException
{
    public function __construct(
        string $message,
        private readonly int $httpStatus = 0,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $httpStatus, $previous);
    }

    public function httpStatus(): int
    {
        return $this->httpStatus;
    }

    public function isUnauthorized(): bool
    {
        return $this->httpStatus === 401;
    }
}
