<?php

namespace Tests\Unit\Core;

use App\Core\Events\ModuleRegistered;
use App\Core\Exceptions\DuplicateModuleException;
use App\Core\Exceptions\ModuleNotFoundException;
use App\Core\Modules\ModuleDefinition;
use App\Core\Modules\ModuleRegistry;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class ModuleRegistryTest extends TestCase
{
    public function test_configured_modules_are_registered_with_expected_metadata(): void
    {
        $registry = $this->app->make(ModuleRegistry::class);

        $this->assertTrue($registry->has('store'));
        $this->assertTrue($registry->has('catalog'));
        $this->assertTrue($registry->has('checkout'));

        $store = $registry->get('store');

        $this->assertSame('Store', $store->name);
        $this->assertSame('store', $store->identifier);
        $this->assertSame('1.0.0', $store->version);
        $this->assertNotEmpty($store->description);
        $this->assertTrue($store->enabled);
        $this->assertTrue($store->required);
        $this->assertNotEmpty($store->provider);
    }

    public function test_duplicate_module_identifiers_are_rejected(): void
    {
        $registry = $this->app->make(ModuleRegistry::class);

        $this->expectException(DuplicateModuleException::class);

        $registry->register(new ModuleDefinition(
            name: 'Store Duplicate',
            identifier: 'store',
            version: '9.9.9',
            description: 'Should fail',
            dependencies: [],
            enabled: true,
            required: true,
            provider: 'FakeProvider',
        ));
    }

    public function test_getting_unknown_module_throws(): void
    {
        $registry = $this->app->make(ModuleRegistry::class);

        $this->expectException(ModuleNotFoundException::class);

        $registry->get('does-not-exist');
    }

    public function test_registering_a_module_dispatches_event(): void
    {
        Event::fake([ModuleRegistered::class]);

        $registry = new ModuleRegistry($this->app['events']);

        $module = new ModuleDefinition(
            name: 'Demo',
            identifier: 'demo',
            version: '1.0.0',
            description: 'Demo module',
            dependencies: [],
            enabled: true,
            required: false,
            provider: 'DemoProvider',
        );

        $registry->register($module);

        Event::assertDispatched(ModuleRegistered::class, function (ModuleRegistered $event) {
            return $event->module->identifier === 'demo';
        });
    }
}
