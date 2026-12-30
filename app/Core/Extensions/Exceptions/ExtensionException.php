<?php

namespace App\Core\Extensions\Exceptions;

use RuntimeException;

class ExtensionException extends RuntimeException
{
    public static function duplicateIdentifier(string $identifier, string $pathA, string $pathB): self
    {
        return new self("Duplicate extension identifier [{$identifier}] found at [{$pathA}] and [{$pathB}].");
    }

    public static function notFound(string $identifier): self
    {
        return new self("Extension [{$identifier}] was not found under the trusted extensions path.");
    }

    public static function notTrusted(string $identifier): self
    {
        return new self("Extension [{$identifier}] is not a trusted Composer-installed package. Upload/install of arbitrary PHP is not supported.");
    }

    public static function incompatible(string $identifier, string $reason): self
    {
        return new self("Extension [{$identifier}] cannot be activated: {$reason}");
    }

    public static function notInstalled(string $identifier): self
    {
        return new self("Extension [{$identifier}] must be installed before it can be activated.");
    }

    public static function alreadyActive(string $identifier): self
    {
        return new self("Extension [{$identifier}] is already active.");
    }

    public static function installFailed(string $identifier, string $reason): self
    {
        return new self("Installation of extension [{$identifier}] failed: {$reason}");
    }

    public static function invalidManifest(string $path, string $reason): self
    {
        return new self("Invalid extension manifest at [{$path}]: {$reason}");
    }
}
