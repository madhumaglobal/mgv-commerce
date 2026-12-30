<?php

namespace App\Modules\Checkout\Providers;

use App\Core\Providers\ModuleServiceProvider;
use App\Modules\Checkout\Contracts\CheckoutServiceContract;
use App\Modules\Checkout\Contracts\CheckoutTotalsCalculatorContract;
use App\Modules\Checkout\Services\CheckoutService;
use App\Modules\Checkout\Services\CheckoutTotalsCalculator;
use App\Modules\Orders\Services\OrderNumberGenerator;

class CheckoutServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->safeSingleton(CheckoutTotalsCalculatorContract::class, CheckoutTotalsCalculator::class);
        $this->safeSingleton(CheckoutTotalsCalculator::class, CheckoutTotalsCalculator::class);
        $this->safeSingleton(OrderNumberGenerator::class, OrderNumberGenerator::class);
        $this->safeSingleton(CheckoutServiceContract::class, CheckoutService::class);
        $this->safeSingleton(CheckoutService::class, CheckoutService::class);
    }

    public function boot(): void
    {
        //
    }
}
