<?php

namespace App\Modules\Shipping\Contracts;

use Illuminate\Support\Collection;

interface ShippingProviderRegistryContract
{
    public function register(ShippingProviderInterface $provider): void;

    public function get(string $key): ShippingProviderInterface;

    public function has(string $key): bool;

    /**
     * @return Collection<string, ShippingProviderInterface>
     */
    public function all(): Collection;

    public function defaultKey(): string;
}
