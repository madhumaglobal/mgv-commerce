<?php

namespace App\Core\Themes;

final class ThemeManifest
{
    /**
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $assets
     * @param  list<string>  $requiredViews
     */
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $version,
        public readonly string $author,
        public readonly string $description,
        public readonly string $minCoreVersion,
        public readonly array $config = [],
        public readonly array $assets = [],
        public readonly array $requiredViews = [],
        public readonly ?string $parent = null,
        public readonly string $path = '',
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data, string $path = '', ?string $directoryId = null): self
    {
        $id = (string) ($data['id'] ?? $data['name'] ?? $directoryId ?? '');
        $displayName = (string) ($data['display_name'] ?? $data['name'] ?? $id);

        return new self(
            id: $id,
            name: $displayName,
            version: (string) ($data['version'] ?? '0.0.0'),
            author: (string) ($data['author'] ?? ''),
            description: (string) ($data['description'] ?? ''),
            minCoreVersion: (string) ($data['min_core_version'] ?? $data['requires']['mgv'] ?? '0.4.0'),
            config: is_array($data['config'] ?? null) ? $data['config'] : [],
            assets: is_array($data['assets'] ?? null) ? $data['assets'] : [],
            requiredViews: array_values(array_filter(array_map('strval', (array) ($data['required_views'] ?? [])))),
            parent: isset($data['parent']) ? (is_string($data['parent']) ? $data['parent'] : null) : null,
            path: $path,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'version' => $this->version,
            'author' => $this->author,
            'description' => $this->description,
            'min_core_version' => $this->minCoreVersion,
            'config' => $this->config,
            'assets' => $this->assets,
            'required_views' => $this->requiredViews,
            'parent' => $this->parent,
            'path' => $this->path,
        ];
    }

    /**
     * @return list<string>
     */
    public function cssEntries(): array
    {
        $css = $this->assets['css'] ?? [];

        return array_values(array_filter(array_map('strval', (array) $css)));
    }

    /**
     * @return list<string>
     */
    public function jsEntries(): array
    {
        $js = $this->assets['js'] ?? [];

        return array_values(array_filter(array_map('strval', (array) $js)));
    }

    public function usesVite(): bool
    {
        return (bool) ($this->assets['vite'] ?? true);
    }
}
