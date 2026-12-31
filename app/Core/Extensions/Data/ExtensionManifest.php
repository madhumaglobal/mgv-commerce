<?php

namespace App\Core\Extensions\Data;

use App\Core\Extensions\Enums\ExtensionType;

final class ExtensionManifest
{
    /**
     * @param  array{mgv?: string, php?: string, modules?: list<string>, extensions?: list<string>}  $requires
     * @param  list<string>  $dependencies
     * @param  array<string, mixed>  $config
     * @param  array{css?: list<string>, js?: list<string>}  $assets
     */
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $version,
        public readonly ExtensionType $type,
        public readonly string $author,
        public readonly string $description,
        public readonly string $provider,
        public readonly array $requires,
        public readonly array $dependencies,
        public readonly array $config,
        public readonly array $assets,
        public readonly string $migrationsPath,
        public readonly string $path,
        public readonly string $packageName,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data, string $path, string $packageName = ''): self
    {
        $id = (string) ($data['id'] ?? $data['name'] ?? '');
        $typeValue = (string) ($data['type'] ?? 'utility');
        $type = ExtensionType::tryFrom($typeValue) ?? ExtensionType::Utility;

        $requires = is_array($data['requires'] ?? null) ? $data['requires'] : [];
        $dependencies = array_values(array_filter(array_map(
            'strval',
            (array) ($data['dependencies'] ?? $requires['extensions'] ?? []),
        )));

        $modules = array_values(array_filter(array_map('strval', (array) ($requires['modules'] ?? []))));
        $extDeps = array_values(array_filter(array_map('strval', (array) ($requires['extensions'] ?? $dependencies))));

        return new self(
            id: $id,
            name: (string) ($data['display_name'] ?? $data['name'] ?? $id),
            version: (string) ($data['version'] ?? '0.0.0'),
            type: $type,
            author: (string) ($data['author'] ?? ''),
            description: (string) ($data['description'] ?? ''),
            provider: (string) ($data['provider'] ?? ''),
            requires: [
                'mgv' => (string) ($requires['mgv'] ?? '^0.4'),
                'php' => (string) ($requires['php'] ?? '^8.3'),
                'modules' => $modules,
                'extensions' => $extDeps,
            ],
            dependencies: $extDeps !== [] ? $extDeps : $dependencies,
            config: is_array($data['config'] ?? null) ? $data['config'] : [],
            assets: is_array($data['assets'] ?? null) ? $data['assets'] : [],
            migrationsPath: (string) ($data['migrations'] ?? 'database/migrations'),
            path: $path,
            packageName: $packageName !== '' ? $packageName : $id,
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
            'type' => $this->type->value,
            'author' => $this->author,
            'description' => $this->description,
            'provider' => $this->provider,
            'requires' => $this->requires,
            'dependencies' => $this->dependencies,
            'config' => $this->config,
            'assets' => $this->assets,
            'migrations' => $this->migrationsPath,
            'path' => $this->path,
            'package' => $this->packageName,
        ];
    }

    public function absoluteMigrationsPath(): string
    {
        return rtrim($this->path, '/').'/'.ltrim($this->migrationsPath, '/');
    }

    /**
     * @return list<string>
     */
    public function cssEntries(): array
    {
        return array_values(array_filter(array_map('strval', (array) ($this->assets['css'] ?? []))));
    }

    /**
     * @return list<string>
     */
    public function jsEntries(): array
    {
        return array_values(array_filter(array_map('strval', (array) ($this->assets['js'] ?? []))));
    }
}
