<?php

namespace App\Modules\Store\Contracts;

use App\Modules\Store\Data\StoreSettingsData;
use App\Modules\Store\Models\Store;

/**
 * Canonical store settings API for other modules.
 * v1.0 exposes a single active store; multi-store can resolve by code later.
 */
interface StoreSettingsContract
{
    public function current(): StoreSettingsData;

    public function currentStore(): Store;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(array $attributes): StoreSettingsData;

    public function forgetCache(): void;

    public function isMaintenanceMode(): bool;
}
