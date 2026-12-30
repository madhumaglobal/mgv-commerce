<?php

namespace App\Core\Providers;

use App\Core\Modules\ServiceProtection;
use Illuminate\Support\ServiceProvider;

/**
 * Base provider for MGV modules. Use safeBind/safeSingleton so modules
 * cannot silently override protected core services.
 */
abstract class ModuleServiceProvider extends ServiceProvider
{
    protected function safeBind(string $abstract, mixed $concrete = null, bool $shared = false): void
    {
        $this->protection()->assertCanBind($abstract);
        $this->app->bind($abstract, $concrete, $shared);
    }

    protected function safeSingleton(string $abstract, mixed $concrete = null): void
    {
        $this->protection()->assertCanBind($abstract);
        $this->app->singleton($abstract, $concrete);
    }

    protected function protection(): ServiceProtection
    {
        return $this->app->make(ServiceProtection::class);
    }
}
