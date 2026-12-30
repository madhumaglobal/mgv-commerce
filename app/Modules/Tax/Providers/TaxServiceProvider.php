<?php

namespace App\Modules\Tax\Providers;

use App\Core\Providers\ModuleServiceProvider;
use App\Modules\Tax\Contracts\TaxCalculatorContract;
use App\Modules\Tax\Contracts\TaxClassRepositoryContract;
use App\Modules\Tax\Contracts\TaxRateRepositoryContract;
use App\Modules\Tax\Services\TaxCalculator;
use App\Modules\Tax\Services\TaxClassService;
use App\Modules\Tax\Services\TaxRateService;

class TaxServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->safeSingleton(TaxCalculatorContract::class, TaxCalculator::class);
        $this->safeSingleton(TaxCalculator::class, TaxCalculator::class);
        $this->safeSingleton(TaxClassRepositoryContract::class, TaxClassService::class);
        $this->safeSingleton(TaxClassService::class, TaxClassService::class);
        $this->safeSingleton(TaxRateRepositoryContract::class, TaxRateService::class);
        $this->safeSingleton(TaxRateService::class, TaxRateService::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(app_path('Modules/Tax/Database/Migrations'));
    }
}
