<?php

namespace App\Core\Install;

use RuntimeException;

class InstallException extends RuntimeException
{
    public static function alreadyInstalled(): self
    {
        return new self('MGV Commerce is already installed.');
    }

    public static function stepNotReady(string $step): self
    {
        return new self("Installation step [{$step}] is not available yet.");
    }

    public static function requirementsFailed(): self
    {
        return new self('Server requirements were not met.');
    }

    public static function databaseFailed(string $message): self
    {
        return new self('Database connection failed: '.$message);
    }

    public static function migrationFailed(string $message): self
    {
        return new self('Database migration failed: '.$message);
    }
}
