<?php

namespace App\Modules\Store\Providers;

use App\Core\Providers\ModuleServiceProvider;
use App\Modules\Store\Contracts\StoreSettingsContract;
use App\Modules\Store\Services\StoreSettingsService;
use Illuminate\Support\Facades\Schema;

class StoreServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->safeSingleton(StoreSettingsContract::class, StoreSettingsService::class);
        $this->safeSingleton(StoreSettingsService::class, StoreSettingsService::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(app_path('Modules/Store/Database/Migrations'));

        $this->app->booted(function () {
            $this->syncLegacyConfiguration();
        });
    }

    private function syncLegacyConfiguration(): void
    {
        try {
            if (! Schema::hasTable('stores')) {
                return;
            }

            /** @var StoreSettingsContract $settings */
            $settings = $this->app->make(StoreSettingsContract::class);
            $current = $settings->current();

            config([
                'mgv.store.name' => $current->name,
                'mgv.store.email' => $current->contactEmail,
                'mgv.store.currency' => $current->currency,
                'mgv.store.currency_symbol' => $current->currencySymbol,
                'mgv.store.locale' => $current->locale,
                'mgv.store.timezone' => $current->timezone,
                'mgv.store.country' => $current->country,
                'mgv.store.online_pricing' => $current->usesOnlinePrices(),
                'mgv.store.product_seo' => $current->showsProductSeo(),
                'mgv.store.product_dimensions' => $current->showsProductDimensions(),
                'mgv.store.show_prices' => $current->showsProductPrices(),
                'mgv.store.show_filters' => $current->showsProductFilters(),
                'mgv.store.shipments_enabled' => $current->showsShipments(),
            ]);
        } catch (\Throwable) {
            // Fresh installs / installer may not have stores yet.
        }
    }
}
