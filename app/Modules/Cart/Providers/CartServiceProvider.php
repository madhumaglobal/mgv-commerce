<?php

namespace App\Modules\Cart\Providers;

use App\Core\Providers\ModuleServiceProvider;
use App\Modules\Cart\Contracts\CartManagerContract;
use App\Modules\Cart\Services\CartCalculator;
use App\Modules\Cart\Services\CartManager;

class CartServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->safeSingleton(CartCalculator::class, CartCalculator::class);
        $this->safeSingleton(CartManagerContract::class, CartManager::class);
        $this->safeSingleton(CartManager::class, CartManager::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(app_path('Modules/Cart/Database/Migrations'));
    }
}
