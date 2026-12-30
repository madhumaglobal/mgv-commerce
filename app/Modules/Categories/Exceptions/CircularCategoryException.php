<?php

namespace App\Modules\Categories\Exceptions;

use RuntimeException;

class CircularCategoryException extends RuntimeException
{
    public static function forParent(): self
    {
        return new self('A category cannot be its own parent or nested under one of its descendants.');
    }
}
