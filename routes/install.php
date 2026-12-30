<?php

use App\Core\Install\Http\Controllers\InstallController;
use App\Core\Install\Http\Middleware\EnsureInstallerAccessible;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web installer routes
|--------------------------------------------------------------------------
|
| Available only while MGV Commerce is not installed. Mutating operations are
| POST-only. These routes never return database credentials in responses.
|
*/

Route::middleware(['web', EnsureInstallerAccessible::class])
    ->prefix('install')
    ->name('install.')
    ->group(function () {
        Route::get('/', [InstallController::class, 'welcome'])->name('welcome');
        Route::post('/welcome', [InstallController::class, 'acceptWelcome'])->name('welcome.accept');

        Route::get('/requirements', [InstallController::class, 'requirements'])->name('requirements');
        Route::post('/requirements', [InstallController::class, 'passRequirements'])->name('requirements.pass');

        Route::get('/extensions', [InstallController::class, 'extensions'])->name('extensions');
        Route::post('/extensions', [InstallController::class, 'passExtensions'])->name('extensions.pass');

        Route::get('/permissions', [InstallController::class, 'permissions'])->name('permissions');
        Route::post('/permissions', [InstallController::class, 'passPermissions'])->name('permissions.pass');

        Route::get('/database', [InstallController::class, 'database'])->name('database');
        Route::post('/database', [InstallController::class, 'saveDatabase'])->name('database.save');

        Route::get('/database-test', [InstallController::class, 'databaseTest'])->name('database-test');
        Route::post('/database-test', [InstallController::class, 'runDatabaseTest'])->name('database-test.run');

        Route::get('/migrate', [InstallController::class, 'migrate'])->name('migrate');
        Route::post('/migrate', [InstallController::class, 'runMigrations'])->name('migrate.run');

        Route::get('/store', [InstallController::class, 'store'])->name('store');
        Route::post('/store', [InstallController::class, 'saveStore'])->name('store.save');

        Route::get('/admin', [InstallController::class, 'admin'])->name('admin');
        Route::post('/admin', [InstallController::class, 'saveAdmin'])->name('admin.save');

        Route::get('/application', [InstallController::class, 'application'])->name('application');
        Route::post('/application', [InstallController::class, 'saveApplication'])->name('application.save');

        Route::get('/complete', [InstallController::class, 'complete'])->name('complete');
        Route::post('/complete', [InstallController::class, 'finish'])->name('complete.finish');
    });
