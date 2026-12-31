<?php

use App\Core\Auth\Http\Middleware\EnsureAdminAccess;
use App\Core\Auth\Http\Middleware\EnsurePermission;
use App\Core\Auth\Http\Middleware\EnsureUserIsActive;
use App\Core\Install\Http\Middleware\RedirectIfNotInstalled;
use App\Http\Middleware\RecoverInterruptedUpdate;
use App\Modules\Customers\Http\Middleware\EnforceCustomerLoginSetting;
use App\Modules\Store\Http\Middleware\RedirectIfStoreMaintenance;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            require __DIR__.'/../routes/storefront.php';
            require __DIR__.'/../routes/install.php';
            require __DIR__.'/../routes/admin.php';
            require __DIR__.'/../routes/customer.php';
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'mgv.installed' => RedirectIfNotInstalled::class,
            'mgv.permission' => EnsurePermission::class,
            'mgv.admin' => EnsureAdminAccess::class,
            'mgv.active' => EnsureUserIsActive::class,
            'mgv.store.maintenance' => RedirectIfStoreMaintenance::class,
        ]);

        $middleware->appendToGroup('web', [
            RedirectIfNotInstalled::class,
            RecoverInterruptedUpdate::class,
            RedirectIfStoreMaintenance::class,
            EnforceCustomerLoginSetting::class,
        ]);

        $middleware->prependToPriorityList(
            before: AuthenticatesRequests::class,
            prepend: EnforceCustomerLoginSetting::class,
        );

        $middleware->redirectGuestsTo(function (Request $request) {
            if ($request->is('admin', 'admin/*')) {
                return route('admin.login');
            }

            if ($request->is('account', 'account/*')) {
                return route('customer.login');
            }

            return route('customer.login');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
