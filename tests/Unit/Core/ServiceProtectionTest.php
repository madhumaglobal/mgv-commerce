<?php

namespace Tests\Unit\Core;

use App\Core\Exceptions\CoreServiceOverrideException;
use App\Core\Modules\ModuleRegistry;
use App\Core\Modules\ServiceProtection;
use App\Core\Providers\ModuleServiceProvider;
use Tests\TestCase;

class ServiceProtectionTest extends TestCase
{
    public function test_protected_core_services_cannot_be_overridden_via_safe_bind(): void
    {
        $protection = $this->app->make(ServiceProtection::class);

        $this->assertTrue($protection->isProtected(ModuleRegistry::class));

        $provider = new class($this->app) extends ModuleServiceProvider
        {
            public function register(): void {}

            public function attemptOverride(): void
            {
                $this->safeSingleton(ModuleRegistry::class, fn () => 'hijacked');
            }
        };

        $this->expectException(CoreServiceOverrideException::class);

        $provider->attemptOverride();
    }

    public function test_unprotected_bindings_are_allowed_via_safe_bind(): void
    {
        $provider = new class($this->app) extends ModuleServiceProvider
        {
            public function register(): void {}

            public function attemptBind(): void
            {
                $this->safeSingleton('mgv.testing.demo', fn () => 'ok');
            }
        };

        $provider->attemptBind();

        $this->assertSame('ok', $this->app->make('mgv.testing.demo'));
    }
}
