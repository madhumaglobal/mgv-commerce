<?php

namespace App\Core\Exceptions;

use RuntimeException;

class ModuleDependencyException extends RuntimeException
{
    public static function missingDependency(string $module, string $dependency): self
    {
        return new self(
            "Cannot activate module [{$module}] because dependency [{$dependency}] is not enabled."
        );
    }

    public static function dependentEnabled(string $module, string $dependent): self
    {
        return new self(
            "Cannot disable module [{$module}] because dependent module [{$dependent}] is still enabled."
        );
    }

    public static function unknownDependency(string $module, string $dependency): self
    {
        return new self(
            "Module [{$module}] declares unknown dependency [{$dependency}]."
        );
    }
}
