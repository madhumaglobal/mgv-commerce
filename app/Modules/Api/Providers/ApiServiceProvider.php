<?php

namespace App\Modules\Api\Providers;

use App\Core\Providers\ModuleServiceProvider;
use App\Modules\Api\Contracts\ApiTokenManagerContract;
use App\Modules\Api\Contracts\WebhookDispatcherContract;
use App\Modules\Api\Http\Middleware\AuthenticateApiToken;
use App\Modules\Api\Http\Middleware\EnsureApiScope;
use App\Modules\Api\Observers\InventoryWebhookObserver;
use App\Modules\Api\Observers\OrderWebhookObserver;
use App\Modules\Api\Observers\PaymentWebhookObserver;
use App\Modules\Api\Observers\ProductWebhookObserver;
use App\Modules\Api\Observers\ShipmentWebhookObserver;
use App\Modules\Api\Services\ApiTokenManager;
use App\Modules\Api\Services\WebhookDispatcher;
use App\Modules\Api\Services\WebhookInboundGuard;
use App\Modules\Catalog\Models\Product;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Models\Payment;
use App\Modules\Shipping\Models\Shipment;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class ApiServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(config_path('mgv_api.php'), 'mgv_api');

        $this->safeSingleton(ApiTokenManager::class, ApiTokenManager::class);
        $this->safeSingleton(ApiTokenManagerContract::class, fn ($app) => $app->make(ApiTokenManager::class));
        $this->safeSingleton(WebhookDispatcher::class, WebhookDispatcher::class);
        $this->safeSingleton(WebhookDispatcherContract::class, fn ($app) => $app->make(WebhookDispatcher::class));
        $this->safeSingleton(WebhookInboundGuard::class, WebhookInboundGuard::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(app_path('Modules/Api/Database/Migrations'));

        $this->app['router']->aliasMiddleware('mgv.api.auth', AuthenticateApiToken::class);
        $this->app['router']->aliasMiddleware('mgv.api.scope', EnsureApiScope::class);

        $this->configureRateLimiting();
        $this->registerObservers();

        Route::middleware('api')->group(app_path('Modules/Api/Routes/api.php'));
    }

    private function configureRateLimiting(): void
    {
        RateLimiter::for('mgv-api', function (Request $request) {
            $key = $request->user()?->getAuthIdentifier()
                ?? $request->ip();

            return Limit::perMinute((int) config('mgv_api.rate_limit.per_minute', 60))->by((string) $key);
        });

        RateLimiter::for('mgv-api-auth', function (Request $request) {
            return Limit::perMinute((int) config('mgv_api.rate_limit.auth_per_minute', 10))
                ->by($request->ip().'|'.$request->input('email', ''));
        });
    }

    private function registerObservers(): void
    {
        Product::observe(ProductWebhookObserver::class);
        Order::observe(OrderWebhookObserver::class);
        Payment::observe(PaymentWebhookObserver::class);
        InventoryItem::observe(InventoryWebhookObserver::class);
        Shipment::observe(ShipmentWebhookObserver::class);
    }
}
