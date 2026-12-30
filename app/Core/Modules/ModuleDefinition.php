<?php

namespace App\Core\Modules;

final class ModuleDefinition
{
    /**
     * @param  list<string>  $dependencies
     */
    public function __construct(
        public readonly string $name,
        public readonly string $identifier,
        public readonly string $version,
        public readonly string $description,
        public readonly array $dependencies,
        public readonly bool $enabled,
        public readonly bool $required,
        public readonly string $provider,
    ) {}

    /**
     * @param  array<string, mixed>  $config
     */
    public static function fromConfig(array $config): self
    {
        $identifier = (string) ($config['identifier'] ?? '');

        return new self(
            name: (string) ($config['name'] ?? $identifier),
            identifier: $identifier,
            version: (string) ($config['version'] ?? '0.0.0'),
            description: (string) ($config['description'] ?? ''),
            dependencies: array_values(array_map('strval', $config['dependencies'] ?? [])),
            enabled: (bool) ($config['enabled'] ?? false),
            required: (bool) ($config['required'] ?? false),
            provider: (string) ($config['provider'] ?? ''),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'identifier' => $this->identifier,
            'version' => $this->version,
            'description' => $this->description,
            'dependencies' => $this->dependencies,
            'enabled' => $this->enabled,
            'required' => $this->required,
            'provider' => $this->provider,
        ];
    }

    public function withEnabled(bool $enabled): self
    {
        return new self(
            name: $this->name,
            identifier: $this->identifier,
            version: $this->version,
            description: $this->description,
            dependencies: $this->dependencies,
            enabled: $enabled,
            required: $this->required,
            provider: $this->provider,
        );
    }
}
