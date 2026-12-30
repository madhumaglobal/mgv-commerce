<?php

namespace Tests\Unit\Core;

use App\Core\Events\ModuleDisabled;
use App\Core\Events\ModuleEnabled;
use App\Core\Exceptions\ModuleDependencyException;
use App\Core\Exceptions\RequiredModuleException;
use App\Core\Modules\ModuleDefinition;
use App\Core\Modules\ModuleManager;
use App\Core\Modules\ModuleRegistry;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class ModuleManagerTest extends TestCase
{
    public function test_required_core_modules_cannot_be_disabled(): void
    {
        $manager = $this->app->make(ModuleManager::class);

        $this->expectException(RequiredModuleException::class);

        $manager->deactivate('store');
    }

    public function test_optional_module_can_be_disabled_and_reenabled(): void
    {
        Event::fake([ModuleDisabled::class, ModuleEnabled::class]);

        $this->app->forgetInstance(ModuleManager::class);

        $manager = $this->app->make(ModuleManager::class);
        $registry = $this->app->make(ModuleRegistry::class);

        $disabled = $manager->deactivate('reports');

        $this->assertFalse($disabled->enabled);
        $this->assertFalse($registry->isEnabled('reports'));
        Event::assertDispatched(ModuleDisabled::class);

        $enabled = $manager->activate('reports');

        $this->assertTrue($enabled->enabled);
        $this->assertTrue($registry->isEnabled('reports'));
        Event::assertDispatched(ModuleEnabled::class);
    }

    public function test_activation_requires_dependencies_to_be_enabled(): void
    {
        $registry = $this->app->make(ModuleRegistry::class);
        $manager = $this->app->make(ModuleManager::class);

        $registry->clear();

        $registry->register(new ModuleDefinition(
            name: 'Alpha',
            identifier: 'alpha',
            version: '1.0.0',
            description: 'Base',
            dependencies: [],
            enabled: false,
            required: false,
            provider: 'AlphaProvider',
        ));

        $registry->register(new ModuleDefinition(
            name: 'Beta',
            identifier: 'beta',
            version: '1.0.0',
            description: 'Depends on alpha',
            dependencies: ['alpha'],
            enabled: false,
            required: false,
            provider: 'BetaProvider',
        ));

        $this->expectException(ModuleDependencyException::class);
        $this->expectExceptionMessage('dependency [alpha] is not enabled');

        $manager->activate('beta');
    }

    public function test_activation_succeeds_when_dependencies_are_enabled(): void
    {
        $registry = $this->app->make(ModuleRegistry::class);
        $manager = $this->app->make(ModuleManager::class);

        $registry->clear();

        $registry->register(new ModuleDefinition(
            name: 'Alpha',
            identifier: 'alpha',
            version: '1.0.0',
            description: 'Base',
            dependencies: [],
            enabled: false,
            required: false,
            provider: 'AlphaProvider',
        ));

        $registry->register(new ModuleDefinition(
            name: 'Beta',
            identifier: 'beta',
            version: '1.0.0',
            description: 'Depends on alpha',
            dependencies: ['alpha'],
            enabled: false,
            required: false,
            provider: 'BetaProvider',
        ));

        $manager->activate('alpha');
        $beta = $manager->activate('beta');

        $this->assertTrue($beta->enabled);
        $this->assertTrue($registry->isEnabled('beta'));
    }

    public function test_cannot_disable_module_when_dependents_are_enabled(): void
    {
        $registry = $this->app->make(ModuleRegistry::class);
        $manager = $this->app->make(ModuleManager::class);

        $registry->clear();

        $registry->register(new ModuleDefinition(
            name: 'Alpha',
            identifier: 'alpha',
            version: '1.0.0',
            description: 'Base',
            dependencies: [],
            enabled: true,
            required: false,
            provider: 'AlphaProvider',
        ));

        $registry->register(new ModuleDefinition(
            name: 'Beta',
            identifier: 'beta',
            version: '1.0.0',
            description: 'Depends on alpha',
            dependencies: ['alpha'],
            enabled: true,
            required: false,
            provider: 'BetaProvider',
        ));

        $this->expectException(ModuleDependencyException::class);
        $this->expectExceptionMessage('dependent module [beta] is still enabled');

        $manager->deactivate('alpha');
    }

    public function test_unknown_dependency_is_rejected_during_validation(): void
    {
        $registry = $this->app->make(ModuleRegistry::class);
        $manager = $this->app->make(ModuleManager::class);

        $registry->clear();

        $registry->register(new ModuleDefinition(
            name: 'Broken',
            identifier: 'broken',
            version: '1.0.0',
            description: 'Missing dependency',
            dependencies: ['missing'],
            enabled: true,
            required: false,
            provider: 'BrokenProvider',
        ));

        $this->expectException(ModuleDependencyException::class);
        $this->expectExceptionMessage('unknown dependency [missing]');

        $manager->validateRegisteredDependencies();
    }
}
