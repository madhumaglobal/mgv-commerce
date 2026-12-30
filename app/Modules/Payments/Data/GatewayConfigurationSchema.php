<?php

namespace App\Modules\Payments\Data;

final class GatewayConfigurationSchema
{
    /**
     * @param  list<GatewayConfigurationField>  $fields  Credential / secret fields
     * @param  list<GatewayConfigurationField>  $settingsFields  Non-secret operational settings
     */
    public function __construct(
        public readonly array $fields = [],
        public readonly array $settingsFields = [],
        public readonly bool $supportsTestMode = true,
        public readonly bool $supportsLiveMode = true,
        public readonly bool $supportsWebhooks = false,
        public readonly bool $supportsRefunds = false,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'fields' => array_map(fn (GatewayConfigurationField $field) => $field->toArray(), $this->fields),
            'settings_fields' => array_map(fn (GatewayConfigurationField $field) => $field->toArray(), $this->settingsFields),
            'supports_test_mode' => $this->supportsTestMode,
            'supports_live_mode' => $this->supportsLiveMode,
            'supports_webhooks' => $this->supportsWebhooks,
            'supports_refunds' => $this->supportsRefunds,
        ];
    }

    /**
     * @return list<string>
     */
    public function secretKeys(): array
    {
        return array_values(array_map(
            fn (GatewayConfigurationField $field) => $field->key,
            array_filter($this->fields, fn (GatewayConfigurationField $field) => $field->secret)
        ));
    }
}
