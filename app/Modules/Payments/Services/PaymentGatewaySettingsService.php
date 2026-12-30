<?php

namespace App\Modules\Payments\Services;

use App\Modules\Payments\Contracts\PaymentGatewayInterface;
use App\Modules\Payments\Contracts\PaymentGatewayRegistryContract;
use App\Modules\Payments\Enums\PaymentMode;
use App\Modules\Payments\Models\PaymentGatewaySetting;
use Illuminate\Support\Facades\DB;

class PaymentGatewaySettingsService
{
    public function __construct(
        private readonly PaymentGatewayRegistryContract $registry,
    ) {}

    public function for(string $gateway): PaymentGatewaySetting
    {
        return PaymentGatewaySetting::query()->firstOrCreate(
            ['gateway' => $gateway],
            $this->defaultsFor($gateway),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function defaultsFor(string $gateway): array
    {
        // COD and counter payments stay on by default. Simulated card is for non-production only unless
        // an operator explicitly enables it after firstOrCreate.
        $enabledByDefault = in_array($gateway, ['cod', 'counter'], true)
            || ($gateway === 'simulated' && ! app()->environment('production'));

        return [
            'is_enabled' => $enabledByDefault,
            'mode' => PaymentMode::Test,
            'credentials' => [],
            'settings' => [],
        ];
    }

    public function isEnabled(string $gateway): bool
    {
        return (bool) $this->for($gateway)->is_enabled;
    }

    public function mode(string $gateway): PaymentMode
    {
        return $this->for($gateway)->mode ?? PaymentMode::Test;
    }

    /**
     * @return array<string, mixed>
     */
    public function credentials(string $gateway): array
    {
        return $this->for($gateway)->decryptedCredentials();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(string $gateway, array $attributes): PaymentGatewaySetting
    {
        return DB::transaction(function () use ($gateway, $attributes) {
            $setting = $this->for($gateway);
            $gatewayInstance = $this->registry->has($gateway) ? $this->registry->get($gateway) : null;
            $secretKeys = $gatewayInstance?->configurationSchema()->secretKeys() ?? [];

            if (array_key_exists('credentials', $attributes) && is_array($attributes['credentials'])) {
                $attributes['credentials'] = $this->mergeCredentials(
                    $setting->decryptedCredentials(),
                    $attributes['credentials'],
                    $secretKeys
                );
            }

            if (array_key_exists('is_enabled', $attributes)) {
                $attributes['is_enabled'] = (bool) $attributes['is_enabled'];
            }

            if (array_key_exists('mode', $attributes)) {
                $attributes['mode'] = PaymentMode::from((string) $attributes['mode']);
            }

            if (array_key_exists('settings', $attributes) && is_array($attributes['settings'])) {
                $attributes['settings'] = array_merge($setting->settings ?? [], $attributes['settings']);
            }

            $setting->fill($attributes)->save();

            return $setting->fresh() ?? $setting;
        });
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function catalog(): array
    {
        return $this->registry->all()->map(function (PaymentGatewayInterface $gateway) {
            $setting = $this->for($gateway->identifier());

            return [
                'identifier' => $gateway->identifier(),
                'name' => $gateway->name(),
                'status' => $gateway->status()->value,
                'status_label' => $gateway->status()->label(),
                'is_enabled' => $setting->is_enabled,
                'mode' => $setting->mode?->value ?? PaymentMode::Test->value,
                'supported_currencies' => $gateway->supportedCurrencies(),
                'schema' => $gateway->configurationSchema()->toArray(),
                'credentials' => $setting->maskedCredentials($gateway->configurationSchema()->secretKeys()),
                'settings' => $setting->settings ?? [],
                'settings_schema' => array_map(
                    fn ($field) => $field->toArray(),
                    $gateway->configurationSchema()->settingsFields
                ),
            ];
        })->values()->all();
    }

    /**
     * @param  array<string, mixed>  $existing
     * @param  array<string, mixed>  $incoming
     * @param  list<string>  $secretKeys
     * @return array<string, mixed>
     */
    private function mergeCredentials(array $existing, array $incoming, array $secretKeys): array
    {
        $merged = $existing;

        foreach ($incoming as $key => $value) {
            if (in_array($key, $secretKeys, true) || str_contains(strtolower((string) $key), 'secret')) {
                // Keep previous secret when admin submits masked placeholder / blank.
                if ($value === null || $value === '' || $value === '••••••••') {
                    continue;
                }
            }

            $merged[$key] = $value;
        }

        return $merged;
    }
}
