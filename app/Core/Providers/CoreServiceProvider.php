<?php

namespace App\Core\Providers;

use App\Core\Configuration\ConfigurationManager;
use App\Core\Configuration\StoreConfiguration;
use App\Core\Console\Commands\HealthCheckCommand;
use App\Core\Console\Commands\UpgradeCommand;
use App\Core\Console\Commands\VersionCommand;
use App\Core\Extensions\Console\Commands\ExtensionActivateCommand;
use App\Core\Extensions\Console\Commands\ExtensionDeactivateCommand;
use App\Core\Extensions\Console\Commands\ExtensionInstallCommand;
use App\Core\Extensions\Console\Commands\ExtensionListCommand;
use App\Core\Extensions\Console\Commands\ExtensionUninstallCommand;
use App\Core\Extensions\Contracts\ExtensionManagerContract;
use App\Core\Extensions\Http\Controllers\ExtensionAssetController;
use App\Core\Extensions\Services\ExtensionAssetRegistrar;
use App\Core\Extensions\Services\ExtensionCompatibilityChecker;
use App\Core\Extensions\Services\ExtensionConfigService;
use App\Core\Extensions\Services\ExtensionDiscovery;
use App\Core\Extensions\Services\ExtensionManager;
use App\Core\Extensions\Services\ExtensionManifestValidator;
use App\Core\Extensions\Services\ExtensionMigrator;
use App\Core\Extensions\Services\ExtensionTrustChecker;
use App\Core\Extensions\Services\MarketplaceExtensionAutoloader;
use App\Core\Health\HealthCheckManager;
use App\Core\Logging\ActivityLogger;
use App\Core\Modules\ModuleDefinition;
use App\Core\Modules\ModuleManager;
use App\Core\Modules\ModuleRegistry;
use App\Core\Modules\ServiceProtection;
use App\Core\Themes\Contracts\ThemeManagerContract;
use App\Core\Themes\ThemeCompatibilityValidator;
use App\Core\Themes\ThemeDiscovery;
use App\Core\Themes\ThemeManager;
use App\Core\Upgrade\UpgradeManager;
use App\Core\Version\ApplicationVersion;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class CoreServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(config_path('mgv.php'), 'mgv');

        $this->app->singleton(ServiceProtection::class);
        $this->app->singleton(ConfigurationManager::class, function ($app) {
            return new ConfigurationManager($app['events']);
        });
        $this->app->singleton(StoreConfiguration::class);
        $this->app->singleton(ApplicationVersion::class, function () {
            return new ApplicationVersion(base_path('VERSION'));
        });
        $this->app->singleton(UpgradeManager::class);
        $this->app->singleton(ActivityLogger::class);
        $this->app->singleton(ModuleRegistry::class);
        $this->app->singleton(ModuleManager::class);
        $this->app->singleton(HealthCheckManager::class);
        $this->app->singleton(ThemeCompatibilityValidator::class);
        $this->app->singleton(ThemeDiscovery::class, function ($app) {
            return new ThemeDiscovery(
                $app->make(ThemeCompatibilityValidator::class),
                (string) config('mgv.themes.path', base_path('themes')),
            );
        });
        $this->app->singleton(ThemeManagerContract::class, ThemeManager::class);
        $this->app->singleton(ThemeManager::class, ThemeManager::class);

        $this->registerExtensionServices();

        $this->registerModulesFromConfig();
        $this->registerEnabledModuleProviders();
    }

    public function boot(): void
    {
        $this->protectCoreServices();
        $this->loadMigrationsFrom(app_path('Core/Database/Migrations'));
        $this->loadMigrationsFrom(app_path('Core/Extensions/Database/Migrations'));

        try {
            $this->app->make(MarketplaceExtensionAutoloader::class)->register();
        } catch (\Throwable $exception) {
            report($exception);
        }

        try {
            $this->app->make(ThemeManagerContract::class)->register();
        } catch (\Throwable $exception) {
            report($exception);
        }

        try {
            $extensions = $this->app->make(ExtensionManagerContract::class);
            $extensions->registerActiveProviders();
            $extensions->registerActiveAssets();
        } catch (\Throwable $exception) {
            report($exception);
        }

        Route::middleware('web')
            ->get('extensions/assets/{vendor}/{package}/{path}', [ExtensionAssetController::class, 'show'])
            ->where('path', '.*')
            ->name('extensions.assets');

        if ($this->app->runningInConsole()) {
            $this->commands([
                HealthCheckCommand::class,
                VersionCommand::class,
                UpgradeCommand::class,
                ExtensionListCommand::class,
                ExtensionInstallCommand::class,
                ExtensionActivateCommand::class,
                ExtensionDeactivateCommand::class,
                ExtensionUninstallCommand::class,
            ]);
        }

        $this->app->make(ModuleManager::class)->validateRegisteredDependencies();
    }

    private function registerExtensionServices(): void
    {
        $path = (string) config('mgv.extensions.path', base_path('extensions'));

        $this->app->singleton(ExtensionManifestValidator::class);
        $this->app->singleton(ExtensionTrustChecker::class, fn () => new ExtensionTrustChecker($path));
        $this->app->singleton(MarketplaceExtensionAutoloader::class);
        $this->app->singleton(ExtensionDiscovery::class, function ($app) use ($path) {
            return new ExtensionDiscovery($app->make(ExtensionManifestValidator::class), $path);
        });
        $this->app->singleton(ExtensionCompatibilityChecker::class);
        $this->app->singleton(ExtensionMigrator::class);
        $this->app->singleton(ExtensionAssetRegistrar::class);
        $this->app->singleton(ExtensionConfigService::class);
        $this->app->singleton(ExtensionManager::class);
        $this->app->singleton(ExtensionManagerContract::class, ExtensionManager::class);
    }

    private function registerModulesFromConfig(): void
    {
        /** @var ModuleRegistry $registry */
        $registry = $this->app->make(ModuleRegistry::class);

        /** @var ConfigurationManager $configuration */
        $configuration = $this->app->make(ConfigurationManager::class);

        foreach (config('mgv.modules', []) as $moduleConfig) {
            if (! is_array($moduleConfig)) {
                continue;
            }

            $identifier = (string) ($moduleConfig['identifier'] ?? '');

            if ($identifier !== '') {
                $moduleConfig['enabled'] = (bool) $configuration->get(
                    "modules.{$identifier}.enabled",
                    $moduleConfig['enabled'] ?? false
                );
            }

            $registry->register(ModuleDefinition::fromConfig($moduleConfig));
        }
    }

    private function registerEnabledModuleProviders(): void
    {
        /** @var ModuleRegistry $registry */
        $registry = $this->app->make(ModuleRegistry::class);

        foreach ($registry->enabled() as $module) {
            if ($module->provider !== '' && class_exists($module->provider)) {
                $this->app->register($module->provider);
            }
        }
    }

    private function protectCoreServices(): void
    {
        /** @var ServiceProtection $protection */
        $protection = $this->app->make(ServiceProtection::class);
        $protection->protectMany(config('mgv.protected_services', []));
    }
}
