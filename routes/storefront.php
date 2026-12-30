<?php

use App\Modules\Cart\Http\Controllers\Storefront\CartController;
use App\Modules\Catalog\Http\Controllers\Storefront\BrandController;
use App\Modules\Catalog\Http\Controllers\Storefront\CategoryController;
use App\Modules\Catalog\Http\Controllers\Storefront\HomeController;
use App\Modules\Catalog\Http\Controllers\Storefront\ProductController;
use App\Modules\Checkout\Http\Controllers\Storefront\CheckoutController;
use App\Modules\Checkout\Http\Controllers\Storefront\PaymentController;
use App\Modules\Content\Http\Controllers\Storefront\PageController;
use App\Modules\Store\Http\Middleware\EnsureOnlineOrdering;
use Illuminate\Support\Facades\Route;

Route::middleware('web')->name('storefront.')->group(function () {
    Route::get('/', HomeController::class)->name('home');

    Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::get('/category/{slug}', [CategoryController::class, 'show'])->name('categories.show');

    Route::get('/brands', [BrandController::class, 'index'])->name('brands.index');
    Route::get('/brand/{slug}', [BrandController::class, 'show'])->name('brands.show');

    Route::get('/products', [ProductController::class, 'index'])->name('products.index');
    Route::get('/search', [ProductController::class, 'index'])->name('search');
    Route::get('/product/{slug}', [ProductController::class, 'show'])->name('products.show');

    Route::middleware(EnsureOnlineOrdering::class)->group(function () {
        Route::get('/cart', [CartController::class, 'show'])->name('cart');
        Route::post('/cart/items', [CartController::class, 'store'])->name('cart.items.store');
        Route::patch('/cart/items/{item}', [CartController::class, 'update'])->name('cart.items.update');
        Route::delete('/cart/items/{item}', [CartController::class, 'destroy'])->name('cart.items.destroy');
        Route::post('/cart/coupon', [CartController::class, 'applyCoupon'])->name('cart.coupon.apply');
        Route::delete('/cart/coupon', [CartController::class, 'removeCoupon'])->name('cart.coupon.destroy');

        Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout');
        Route::post('/checkout', [CheckoutController::class, 'store'])
            ->middleware('throttle:10,1')
            ->name('checkout.store');
    });

    // Confirmation and payment routes stay open so orders placed before going offline can be completed.
    Route::get('/checkout/confirmation/{order}', [CheckoutController::class, 'confirmation'])
        ->name('checkout.confirmation');

    Route::get('/checkout/payment/{intent}/simulate', [PaymentController::class, 'simulate'])
        ->name('checkout.payment.simulate');
    Route::get('/checkout/payment/{intent}/razorpay', [PaymentController::class, 'razorpay'])
        ->name('checkout.payment.razorpay');
    Route::post('/checkout/payment/{intent}/razorpay/verify', [PaymentController::class, 'razorpayVerify'])
        ->middleware('throttle:30,1')
        ->name('checkout.payment.razorpay.verify');
    Route::get('/checkout/payment/{intent}/stripe', [PaymentController::class, 'stripe'])
        ->name('checkout.payment.stripe');
    Route::post('/checkout/payment/{intent}/stripe/verify', [PaymentController::class, 'stripeVerify'])
        ->middleware('throttle:30,1')
        ->name('checkout.payment.stripe.verify');
    Route::post('/checkout/payment/{intent}/confirm', [PaymentController::class, 'confirm'])
        ->middleware('throttle:20,1')
        ->name('checkout.payment.confirm');
    Route::post('/checkout/payment/{intent}/cancel', [PaymentController::class, 'cancel'])
        ->middleware('throttle:20,1')
        ->name('checkout.payment.cancel');
    Route::post('/checkout/payment/{intent}/fail', [PaymentController::class, 'fail'])
        ->middleware('throttle:20,1')
        ->name('checkout.payment.fail');
    Route::get('/checkout/payment/{intent}/return', [PaymentController::class, 'returnSuccess'])
        ->name('checkout.payment.return');
    Route::get('/checkout/payment/{intent}/cancelled', [PaymentController::class, 'cancelled'])
        ->name('checkout.payment.cancelled');
    Route::get('/checkout/payment/{intent}/failed', [PaymentController::class, 'failed'])
        ->name('checkout.payment.failed');

    Route::get('/contact', [PageController::class, 'contact'])->name('contact');
    Route::post('/contact', [PageController::class, 'submitContact'])
        ->middleware('throttle:5,1')
        ->name('contact.submit');
    Route::get('/pages/{slug}', [PageController::class, 'show'])
        ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')
        ->name('pages.show');
});
