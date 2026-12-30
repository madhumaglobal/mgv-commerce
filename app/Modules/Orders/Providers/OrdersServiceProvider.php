<?php

namespace App\Modules\Orders\Providers;

use App\Core\Providers\ModuleServiceProvider;
use App\Modules\Orders\Services\CounterSaleService;
use App\Modules\Orders\Services\InvoiceService;
use App\Modules\Orders\Services\OrderManagementService;
use App\Modules\Orders\Services\OrderNumberGenerator;
use App\Modules\Orders\Services\OrderStatusService;

class OrdersServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->safeSingleton(OrderNumberGenerator::class, OrderNumberGenerator::class);
        $this->safeSingleton(OrderStatusService::class, OrderStatusService::class);
        $this->safeSingleton(InvoiceService::class, InvoiceService::class);
        $this->safeSingleton(OrderManagementService::class, OrderManagementService::class);
        $this->safeSingleton(CounterSaleService::class, CounterSaleService::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(app_path('Modules/Orders/Database/Migrations'));
    }
}
