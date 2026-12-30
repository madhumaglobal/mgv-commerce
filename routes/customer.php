<?php

use App\Core\Auth\Http\Middleware\EnsureUserIsActive;
use App\Modules\Customers\Http\Controllers\AddressBookController;
use App\Modules\Customers\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Modules\Customers\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Modules\Customers\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Modules\Customers\Http\Controllers\Auth\NewPasswordController;
use App\Modules\Customers\Http\Controllers\Auth\PasswordResetLinkController;
use App\Modules\Customers\Http\Controllers\Auth\RegisteredCustomerController;
use App\Modules\Customers\Http\Controllers\Auth\VerifyEmailController;
use App\Modules\Customers\Http\Controllers\DashboardController;
use App\Modules\Customers\Http\Controllers\ProfileController;
use App\Modules\Customers\Http\Middleware\RedirectIfCustomerAuthenticated;
use App\Modules\Orders\Http\Controllers\Customer\OrderController as CustomerOrderController;
use Illuminate\Support\Facades\Route;

Route::middleware('web')->prefix('account')->name('customer.')->group(function () {
    Route::middleware(RedirectIfCustomerAuthenticated::class)->group(function () {
        Route::get('register', [RegisteredCustomerController::class, 'create'])->name('register');
        Route::post('register', [RegisteredCustomerController::class, 'store'])
            ->middleware('throttle:5,1')
            ->name('register.store');

        Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
        Route::post('login', [AuthenticatedSessionController::class, 'store'])->name('login.store');

        Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
        Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])
            ->middleware('throttle:5,1')
            ->name('password.email');

        Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
        Route::post('reset-password', [NewPasswordController::class, 'store'])->name('password.store');
    });

    Route::middleware(['auth:customer', EnsureUserIsActive::class.':customer'])->group(function () {
        Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

        Route::get('verify-email', EmailVerificationPromptController::class)->name('verification.notice');
        Route::get('verify-email/{id}/{hash}', VerifyEmailController::class)
            ->middleware(['signed', 'throttle:6,1'])
            ->name('verification.verify');
        Route::post('email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
            ->middleware('throttle:6,1')
            ->name('verification.send');

        Route::middleware('verified')->group(function () {
            Route::get('/', DashboardController::class)->name('dashboard');

            Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
            Route::patch('profile', [ProfileController::class, 'update'])->name('profile.update');
            Route::put('profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
            Route::delete('profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

            Route::get('addresses', [AddressBookController::class, 'index'])->name('addresses.index');
            Route::post('addresses', [AddressBookController::class, 'store'])->name('addresses.store');
            Route::put('addresses/{address}', [AddressBookController::class, 'update'])->name('addresses.update');
            Route::delete('addresses/{address}', [AddressBookController::class, 'destroy'])->name('addresses.destroy');

            Route::get('orders', [CustomerOrderController::class, 'index'])->name('orders.index');
            Route::get('orders/{order}', [CustomerOrderController::class, 'show'])->name('orders.show');
            Route::get('orders/{order}/invoice', [CustomerOrderController::class, 'invoice'])->name('orders.invoice');
            Route::post('orders/{order}/notes', [CustomerOrderController::class, 'storeNote'])->name('orders.notes.store');
        });
    });
});

// Compatibility alias used by registration redirect before named customer verification route is preferred.
Route::redirect('/email/verify', '/account/verify-email');
