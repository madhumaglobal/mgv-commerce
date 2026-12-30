<?php

namespace App\Modules\Purchases\Providers;

use App\Core\Providers\ModuleServiceProvider;
use App\Modules\Purchases\Services\PurchaseService;
use App\Modules\Purchases\Services\SupplierService;

class PurchasesServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->safeSingleton(PurchaseService::class, PurchaseService::class);
        $this->safeSingleton(SupplierService::class, SupplierService::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(app_path('Modules/Purchases/Database/Migrations'));
    }
}
