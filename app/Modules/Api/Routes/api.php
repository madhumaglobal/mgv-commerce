<?php

use App\Modules\Api\Http\Controllers\V1\AuthController;
use App\Modules\Api\Http\Controllers\V1\BrandController;
use App\Modules\Api\Http\Controllers\V1\CartController;
use App\Modules\Api\Http\Controllers\V1\CategoryController;
use App\Modules\Api\Http\Controllers\V1\CheckoutController;
use App\Modules\Api\Http\Controllers\V1\CouponController;
use App\Modules\Api\Http\Controllers\V1\CustomerController;
use App\Modules\Api\Http\Controllers\V1\InventoryController;
use App\Modules\Api\Http\Controllers\V1\OrderController;
use App\Modules\Api\Http\Controllers\V1\PaymentController;
use App\Modules\Api\Http\Controllers\V1\ProductController;
use App\Modules\Api\Http\Controllers\V1\ShippingController;
use App\Modules\Api\Http\Controllers\V1\StoreController;
use App\Modules\Api\Http\Controllers\V1\WebhookEndpointController;
use App\Modules\Api\Http\Middleware\AuthenticateApiToken;
use App\Modules\Api\Http\Middleware\EnsureApiScope;
use App\Modules\Api\Http\Middleware\EnsureApiScopeWhenAuthenticated;
use App\Modules\Store\Http\Middleware\EnsureOnlineOrdering;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1')->middleware(['api', 'throttle:mgv-api'])->group(function () {
    Route::get('store', [StoreController::class, 'show']);

    Route::get('products', [ProductController::class, 'index']);
    Route::get('products/{idOrSlug}', [ProductController::class, 'show']);

    Route::get('categories', [CategoryController::class, 'index']);
    Route::get('categories/{idOrSlug}', [CategoryController::class, 'show']);

    Route::get('brands', [BrandController::class, 'index']);
    Route::get('brands/{idOrSlug}', [BrandController::class, 'show']);

    Route::middleware('throttle:mgv-api-auth')->group(function () {
        Route::post('auth/token', [AuthController::class, 'storeAdminToken']);
        Route::post('auth/customer/token', [AuthController::class, 'storeCustomerToken']);
    });

    // Guest-capable cart/checkout (X-Cart-Token). Bearer token optional; when present, scopes are enforced.
    Route::middleware([EnsureOnlineOrdering::class, AuthenticateApiToken::class.':optional'])->group(function () {
        Route::middleware([EnsureApiScopeWhenAuthenticated::class.':cart:write'])->prefix('cart')->group(function () {
            Route::get('/', [CartController::class, 'show']);
            Route::post('items', [CartController::class, 'storeItem']);
            Route::patch('items/{itemId}', [CartController::class, 'updateItem']);
            Route::delete('items/{itemId}', [CartController::class, 'destroyItem']);
            Route::post('coupon', [CartController::class, 'applyCoupon']);
            Route::delete('coupon', [CartController::class, 'removeCoupon']);
        });

        Route::middleware([EnsureApiScopeWhenAuthenticated::class.':checkout:write'])->prefix('checkout')->group(function () {
            Route::post('prepare', [CheckoutController::class, 'prepare']);
            Route::post('place', [CheckoutController::class, 'place']);
        });
    });

    Route::middleware([AuthenticateApiToken::class])->group(function () {
        Route::get('auth/me', [AuthController::class, 'me']);
        Route::delete('auth/token', [AuthController::class, 'destroy']);

        Route::middleware([EnsureApiScope::class.':orders:read'])->group(function () {
            Route::get('orders', [OrderController::class, 'index']);
            Route::get('orders/{order}', [OrderController::class, 'show']);
        });

        Route::middleware([EnsureApiScope::class.':payments:read'])->group(function () {
            Route::get('payments/methods', [PaymentController::class, 'methods']);
            Route::get('orders/{order}/payments', [PaymentController::class, 'index']);
            Route::get('payments/{payment}', [PaymentController::class, 'show']);
        });

        Route::middleware([EnsureApiScope::class.':customers:read'])->group(function () {
            Route::get('customers', [CustomerController::class, 'index']);
            Route::get('customers/{customer}', [CustomerController::class, 'show']);
        });

        Route::middleware([EnsureApiScope::class.':customers:write'])->group(function () {
            Route::post('customers', [CustomerController::class, 'store']);
            Route::patch('customers/{customer}', [CustomerController::class, 'update']);
        });

        Route::middleware([EnsureApiScope::class.':inventory:read'])->group(function () {
            Route::get('inventory', [InventoryController::class, 'index']);
            Route::get('inventory/variants/{variantId}', [InventoryController::class, 'show']);
        });

        Route::middleware([EnsureApiScope::class.':coupons:read'])->group(function () {
            Route::get('coupons', [CouponController::class, 'index']);
            Route::get('coupons/{coupon}', [CouponController::class, 'show']);
        });

        Route::middleware([EnsureApiScope::class.':coupons:write'])->post('coupons/preview', [CouponController::class, 'preview']);

        Route::middleware([EnsureApiScope::class.':shipping:read'])->group(function () {
            Route::get('shipping/methods', [ShippingController::class, 'methods']);
            Route::get('shipments', [ShippingController::class, 'index']);
            Route::get('shipments/{shipment}', [ShippingController::class, 'show']);
        });

        Route::middleware([EnsureApiScope::class.':webhooks:manage'])->prefix('webhooks/endpoints')->group(function () {
            Route::get('/', [WebhookEndpointController::class, 'index']);
            Route::post('/', [WebhookEndpointController::class, 'store']);
            Route::patch('{webhookEndpoint}', [WebhookEndpointController::class, 'update']);
            Route::delete('{webhookEndpoint}', [WebhookEndpointController::class, 'destroy']);
            Route::get('{webhookEndpoint}/deliveries', [WebhookEndpointController::class, 'deliveries']);
        });
    });
});
