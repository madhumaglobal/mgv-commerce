<?php

namespace App\Core\Extensions\Services;

use App\Core\Extensions\Models\InstalledExtension;
use Illuminate\Support\Facades\Schema;

class ExtensionConfigService
{
    /**
     * Merge package defaults with persisted DB config under config('extensions.{vendor}.{package}').
     *
     * @param  array<string, mixed>  $defaults
     * @return array<string, mixed>
     */
    public function mergeAndApply(string $identifier, array $defaults = []): array
    {
        $key = $this->configKey($identifier);
        $stored = $this->stored($identifier);
        $merged = array_replace_recursive($defaults, $stored);
        config([$key => $merged]);

        return $merged;
    }

    /**
     * @param  array<string, mixed>  $config
     */
    public function put(string $identifier, array $config): void
    {
        if (! Schema::hasTable('mgv_extensions')) {
            return;
        }

        InstalledExtension::query()->where('identifier', $identifier)->update([
            'config' => $config,
        ]);

        $key = $this->configKey($identifier);
        $existing = config($key, []);
        config([$key => array_replace_recursive(is_array($existing) ? $existing : [], $config)]);
    }

    /**
     * @return array<string, mixed>
     */
    public function get(string $identifier, ?string $dotKey = null, mixed $default = null): mixed
    {
        $bag = config($this->configKey($identifier), $this->stored($identifier));

        if ($dotKey === null) {
            return is_array($bag) ? $bag : [];
        }

        return data_get($bag, $dotKey, $default);
    }

    /**
     * @return array<string, mixed>
     */
    public function stored(string $identifier): array
    {
        if (! Schema::hasTable('mgv_extensions')) {
            return [];
        }

        $record = InstalledExtension::query()->where('identifier', $identifier)->first();

        return is_array($record?->config) ? $record->config : [];
    }

    public function configKey(string $identifier): string
    {
        return 'extensions.'.str_replace('/', '.', $identifier);
    }
}
