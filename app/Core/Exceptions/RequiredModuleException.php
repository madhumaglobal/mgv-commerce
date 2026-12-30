<?php

namespace App\Core\Exceptions;

use RuntimeException;

class RequiredModuleException extends RuntimeException
{
    public static function cannotDisable(string $identifier): self
    {
        return new self("Required core module [{$identifier}] cannot be disabled.");
    }
}
