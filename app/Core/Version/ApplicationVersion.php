<?php

namespace App\Core\Version;

class ApplicationVersion
{
    public function __construct(
        private readonly ?string $versionFile = null,
    ) {}

    public function current(): string
    {
        $file = $this->versionFilePath();

        if (is_string($file) && is_file($file)) {
            $contents = trim((string) file_get_contents($file));

            if ($contents !== '') {
                return $contents;
            }
        }

        return (string) config('mgv.version', '0.0.0');
    }

    public function name(): string
    {
        return (string) config('mgv.name', config('app.name', 'MGV Commerce'));
    }

    public function vendor(): string
    {
        return (string) config('mgv.vendor', 'Madhuma Global Ventures Pvt. Ltd.');
    }

    /**
     * @return array{name: string, version: string, vendor: string}
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name(),
            'version' => $this->current(),
            'vendor' => $this->vendor(),
        ];
    }

    /**
     * Compare the current version against another using PHP version_compare operators.
     */
    public function compare(string $version, string $operator = '>='): bool
    {
        return version_compare($this->normalize($this->current()), $this->normalize($version), $operator);
    }

    private function normalize(string $version): string
    {
        return ltrim(trim($version), 'v');
    }

    private function versionFilePath(): ?string
    {
        return $this->versionFile ?? base_path('VERSION');
    }
}
