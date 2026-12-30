<?php

namespace App\Modules\Shipping\Services;

use App\Modules\Shipping\Contracts\ShippingProviderInterface;
use App\Modules\Shipping\Contracts\ShippingProviderRegistryContract;
use App\Modules\Shipping\Exceptions\ShipmentException;
use App\Modules\Shipping\Providers\ManualShippingProvider;
use Illuminate\Support\Collection;

class ShippingProviderRegistry implements ShippingProviderRegistryContract
{
    /** @var array<string, ShippingProviderInterface> */
    private array $providers = [];

    public function register(ShippingProviderInterface $provider): void
    {
        $key = $provider->key();

        if ($key === '') {
            throw new ShipmentException('Shipping provider key cannot be empty.');
        }

        if (isset($this->providers[$key])) {
            throw new ShipmentException("Shipping provider [{$key}] is already registered.");
        }

        $this->providers[$key] = $provider;
    }

    public function get(string $key): ShippingProviderInterface
    {
        if (! isset($this->providers[$key])) {
            throw new ShipmentException("Shipping provider [{$key}] is not registered.");
        }

        return $this->providers[$key];
    }

    public function has(string $key): bool
    {
        return isset($this->providers[$key]);
    }

    public function all(): Collection
    {
        return collect($this->providers);
    }

    public function defaultKey(): string
    {
        return ManualShippingProvider::KEY;
    }
}
