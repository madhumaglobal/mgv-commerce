<?php

namespace App\Modules\Brands\Providers;

use App\Core\Providers\ModuleServiceProvider;
use App\Modules\Brands\Contracts\BrandRepositoryContract;
use App\Modules\Brands\Services\BrandService;

class BrandsServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->safeSingleton(BrandRepositoryContract::class, BrandService::class);
        $this->safeSingleton(BrandService::class, BrandService::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(app_path('Modules/Brands/Database/Migrations'));
    }
}
