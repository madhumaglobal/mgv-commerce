<?php

namespace App\Modules\Categories\Providers;

use App\Core\Providers\ModuleServiceProvider;
use App\Modules\Categories\Contracts\CategoryRepositoryContract;
use App\Modules\Categories\Services\CategoryService;

class CategoriesServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->safeSingleton(CategoryRepositoryContract::class, CategoryService::class);
        $this->safeSingleton(CategoryService::class, CategoryService::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(app_path('Modules/Categories/Database/Migrations'));
    }
}
