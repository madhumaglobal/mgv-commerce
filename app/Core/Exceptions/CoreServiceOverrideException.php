<?php

namespace App\Core\Exceptions;

use RuntimeException;

class CoreServiceOverrideException extends RuntimeException
{
    public static function forAbstract(string $abstract): self
    {
        return new self(
            "Refusing to override protected core service [{$abstract}]."
        );
    }
}
