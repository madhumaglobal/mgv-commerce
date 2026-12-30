<?php

namespace App\Modules\Inventory\Providers;

use App\Core\Providers\ModuleServiceProvider;
use App\Modules\Inventory\Contracts\InventoryAdjustmentContract;
use App\Modules\Inventory\Contracts\InventoryFulfillmentContract;
use App\Modules\Inventory\Contracts\InventoryLocationResolverContract;
use App\Modules\Inventory\Contracts\InventoryReportContract;
use App\Modules\Inventory\Contracts\InventoryStockContract;
use App\Modules\Inventory\Services\InventoryLocationResolver;
use App\Modules\Inventory\Services\InventoryPolicy;
use App\Modules\Inventory\Services\InventoryReportService;
use App\Modules\Inventory\Services\InventoryService;

class InventoryServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->safeSingleton(InventoryPolicy::class, InventoryPolicy::class);
        $this->safeSingleton(InventoryLocationResolver::class, InventoryLocationResolver::class);
        $this->safeSingleton(InventoryLocationResolverContract::class, fn ($app) => $app->make(InventoryLocationResolver::class));

        $this->safeSingleton(InventoryService::class, InventoryService::class);
        $this->safeSingleton(InventoryStockContract::class, fn ($app) => $app->make(InventoryService::class));
        $this->safeSingleton(InventoryAdjustmentContract::class, fn ($app) => $app->make(InventoryService::class));
        $this->safeSingleton(InventoryFulfillmentContract::class, fn ($app) => $app->make(InventoryService::class));

        $this->safeSingleton(InventoryReportService::class, InventoryReportService::class);
        $this->safeSingleton(InventoryReportContract::class, fn ($app) => $app->make(InventoryReportService::class));
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(app_path('Modules/Inventory/Database/Migrations'));
    }
}
