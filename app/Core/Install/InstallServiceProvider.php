<?php

namespace App\Core\Install;

use App\Core\Install\Http\Middleware\EnsureInstallerAccessible;
use App\Core\Install\Http\Middleware\RedirectIfNotInstalled;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;

class InstallServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(InstallationLock::class, function () {
            return new InstallationLock(config('mgv.install.lock_path'));
        });

        $this->app->singleton(EnvWriter::class);
        $this->app->singleton(InstallationState::class);
        $this->app->singleton(RequirementsChecker::class);
        $this->app->singleton(ExtensionsChecker::class);
        $this->app->singleton(PermissionsChecker::class);
        $this->app->singleton(DatabaseConfigurator::class);
        $this->app->singleton(Installer::class);

        // Shared hosting / pre-DB safety: use file drivers until installation completes.
        $lockPath = config('mgv.install.lock_path', storage_path('app/mgv/installed.lock'));

        if (! (is_string($lockPath) && is_file($lockPath))) {
            config([
                'session.driver' => 'file',
                'cache.default' => 'file',
                'queue.default' => 'sync',
            ]);
        }
    }

    public function boot(Router $router): void
    {
        $router->aliasMiddleware('mgv.installer', EnsureInstallerAccessible::class);
        $router->aliasMiddleware('mgv.installed', RedirectIfNotInstalled::class);
    }
}
