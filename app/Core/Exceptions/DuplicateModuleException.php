<?php

namespace App\Core\Exceptions;

use RuntimeException;

class DuplicateModuleException extends RuntimeException
{
    public static function forIdentifier(string $identifier): self
    {
        return new self("A module with identifier [{$identifier}] is already registered.");
    }
}
