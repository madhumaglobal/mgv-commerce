<?php

namespace App\Modules\Shipping\Providers;

use App\Core\Providers\ModuleServiceProvider;
use App\Modules\Shipping\Contracts\ShipmentManagementContract;
use App\Modules\Shipping\Contracts\ShippingEstimateContract;
use App\Modules\Shipping\Contracts\ShippingProviderRegistryContract;
use App\Modules\Shipping\Contracts\ShippingZoneRepositoryContract;
use App\Modules\Shipping\Services\ShipmentService;
use App\Modules\Shipping\Services\ShippingProviderRegistry;
use App\Modules\Shipping\Services\ShippingQuoteService;
use App\Modules\Shipping\Services\ShippingZoneService;

class ShippingServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->safeSingleton(ShippingEstimateContract::class, ShippingQuoteService::class);
        $this->safeSingleton(ShippingQuoteService::class, ShippingQuoteService::class);
        $this->safeSingleton(ShippingZoneRepositoryContract::class, ShippingZoneService::class);
        $this->safeSingleton(ShippingZoneService::class, ShippingZoneService::class);

        $this->safeSingleton(ShippingProviderRegistry::class, function ($app) {
            $registry = new ShippingProviderRegistry;
            $registry->register($app->make(ManualShippingProvider::class));

            return $registry;
        });
        $this->safeSingleton(ShippingProviderRegistryContract::class, fn ($app) => $app->make(ShippingProviderRegistry::class));
        $this->safeSingleton(ManualShippingProvider::class, ManualShippingProvider::class);

        $this->safeSingleton(ShipmentService::class, ShipmentService::class);
        $this->safeSingleton(ShipmentManagementContract::class, fn ($app) => $app->make(ShipmentService::class));
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(app_path('Modules/Shipping/Database/Migrations'));
    }
}
