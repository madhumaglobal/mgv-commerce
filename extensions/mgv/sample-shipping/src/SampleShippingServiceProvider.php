<?php

namespace Mgv\SampleShipping;

use App\Extensions\ExtensionServiceProvider;
use App\Modules\Shipping\Contracts\ShippingProviderRegistryContract;

class SampleShippingServiceProvider extends ExtensionServiceProvider
{
    public function extensionId(): string
    {
        return 'mgv/sample-shipping';
    }

    public function register(): void
    {
        $this->safeSingleton(SampleCarrierProvider::class, SampleCarrierProvider::class);
    }

    public function boot(): void
    {
        if (! $this->extensionIsActive()) {
            return;
        }

        $this->app->make(ShippingProviderRegistryContract::class)
            ->register($this->app->make(SampleCarrierProvider::class));
    }
}
