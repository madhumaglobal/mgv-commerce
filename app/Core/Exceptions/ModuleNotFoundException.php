<?php

namespace App\Core\Exceptions;

use RuntimeException;

class ModuleNotFoundException extends RuntimeException
{
    public static function forIdentifier(string $identifier): self
    {
        return new self("Module [{$identifier}] is not registered.");
    }
}
