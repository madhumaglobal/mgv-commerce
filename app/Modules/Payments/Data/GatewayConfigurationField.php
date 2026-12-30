<?php

namespace App\Modules\Payments\Data;

final class GatewayConfigurationField
{
    /**
     * @param  list<string>|null  $options
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly string $type = 'string',
        public readonly bool $secret = false,
        public readonly bool $required = false,
        public readonly ?string $description = null,
        public readonly ?array $options = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'key' => $this->key,
            'label' => $this->label,
            'type' => $this->type,
            'secret' => $this->secret,
            'required' => $this->required,
            'description' => $this->description,
            'options' => $this->options,
        ];
    }
}
