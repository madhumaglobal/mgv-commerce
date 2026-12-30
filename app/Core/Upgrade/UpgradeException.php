<?php

namespace App\Core\Upgrade;

use RuntimeException;

class UpgradeException extends RuntimeException
{
    public static function notInstalled(): self
    {
        return new self('MGV Commerce is not installed. Run the installer before upgrading.');
    }

    public static function validationFailed(string $message): self
    {
        return new self('Upgrade validation failed: '.$message);
    }

    public static function failed(string $message, ?\Throwable $previous = null): self
    {
        return new self('Upgrade failed: '.$message, 0, $previous);
    }
}
