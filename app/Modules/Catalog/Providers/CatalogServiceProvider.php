<?php

namespace App\Modules\Catalog\Providers;

use App\Core\Providers\ModuleServiceProvider;
use App\Modules\Catalog\Contracts\AttributeFilterContract;
use App\Modules\Catalog\Contracts\AttributeRepositoryContract;
use App\Modules\Catalog\Contracts\ProductRepositoryContract;
use App\Modules\Catalog\Contracts\StockAvailabilityContract;
use App\Modules\Catalog\Contracts\StorefrontCatalogContract;
use App\Modules\Catalog\Services\AttributeFilterService;
use App\Modules\Catalog\Services\AttributeService;
use App\Modules\Catalog\Services\AttributeValueValidator;
use App\Modules\Catalog\Services\ProductCsvService;
use App\Modules\Catalog\Services\ProductImageService;
use App\Modules\Catalog\Services\ProductService;
use App\Modules\Catalog\Services\ProductVariantGenerator;
use App\Modules\Catalog\Services\SkuGenerator;
use App\Modules\Catalog\Services\Storefront\StockAvailabilityService;
use App\Modules\Catalog\Services\Storefront\StorefrontCatalogService;
use App\Modules\Catalog\Services\WeightUnitService;

class CatalogServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->safeSingleton(AttributeRepositoryContract::class, AttributeService::class);
        $this->safeSingleton(AttributeService::class, AttributeService::class);
        $this->safeSingleton(AttributeFilterContract::class, AttributeFilterService::class);
        $this->safeSingleton(AttributeFilterService::class, AttributeFilterService::class);
        $this->safeSingleton(AttributeValueValidator::class, AttributeValueValidator::class);

        $this->safeSingleton(SkuGenerator::class, SkuGenerator::class);
        $this->safeSingleton(ProductImageService::class, ProductImageService::class);
        $this->safeSingleton(ProductVariantGenerator::class, ProductVariantGenerator::class);
        $this->safeSingleton(ProductCsvService::class, ProductCsvService::class);
        $this->safeSingleton(ProductRepositoryContract::class, ProductService::class);
        $this->safeSingleton(ProductService::class, ProductService::class);

        $this->safeSingleton(StockAvailabilityContract::class, StockAvailabilityService::class);
        $this->safeSingleton(StockAvailabilityService::class, StockAvailabilityService::class);
        $this->safeSingleton(StorefrontCatalogContract::class, StorefrontCatalogService::class);
        $this->safeSingleton(StorefrontCatalogService::class, StorefrontCatalogService::class);
        $this->safeSingleton(WeightUnitService::class, WeightUnitService::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(app_path('Modules/Catalog/Database/Migrations'));
    }
}
