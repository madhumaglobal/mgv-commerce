<?php

namespace App\Core\Extensions\Data;

final class ExtensionValidationResult
{
    /**
     * @param  list<string>  $errors
     * @param  list<string>  $warnings
     */
    public function __construct(
        public readonly bool $compatible,
        public readonly array $errors = [],
        public readonly array $warnings = [],
        public readonly ?ExtensionManifest $manifest = null,
        public readonly bool $trusted = false,
    ) {}

    public static function failed(string $error, ?ExtensionManifest $manifest = null, bool $trusted = false): self
    {
        return new self(false, [$error], [], $manifest, $trusted);
    }
}
