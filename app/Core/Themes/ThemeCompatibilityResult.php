<?php

namespace App\Core\Themes;

final class ThemeCompatibilityResult
{
    /**
     * @param  list<string>  $errors
     * @param  list<string>  $warnings
     */
    public function __construct(
        public readonly string $identifier,
        public readonly bool $compatible,
        public readonly array $errors = [],
        public readonly array $warnings = [],
        public readonly ?ThemeManifest $manifest = null,
    ) {}

    public function failed(): bool
    {
        return ! $this->compatible;
    }
}
