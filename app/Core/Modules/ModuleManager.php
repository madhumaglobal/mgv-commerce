<?php

namespace App\Core\Modules;

use App\Core\Configuration\ConfigurationManager;
use App\Core\Events\ModuleDisabled;
use App\Core\Events\ModuleEnabled;
use App\Core\Exceptions\ModuleDependencyException;
use App\Core\Exceptions\RequiredModuleException;
use App\Core\Logging\ActivityLogger;
use Illuminate\Contracts\Events\Dispatcher;

class ModuleManager
{
    public function __construct(
        private readonly ModuleRegistry $registry,
        private readonly ConfigurationManager $configuration,
        private readonly Dispatcher $events,
        private readonly ActivityLogger $activity,
    ) {}

    public function activate(string $identifier): ModuleDefinition
    {
        $module = $this->registry->get($identifier);

        if ($module->enabled) {
            return $module;
        }

        $this->assertDependenciesSatisfied($module);

        $updated = $module->withEnabled(true);
        $this->registry->replace($updated);
        $this->persistEnabledState($identifier, true);

        $this->events->dispatch(new ModuleEnabled($updated));
        $this->activity->log('module.activated', [
            'module' => $identifier,
            'version' => $updated->version,
        ]);

        return $updated;
    }

    public function deactivate(string $identifier): ModuleDefinition
    {
        $module = $this->registry->get($identifier);

        if ($module->required) {
            throw RequiredModuleException::cannotDisable($identifier);
        }

        if (! $module->enabled) {
            return $module;
        }

        $this->assertNoEnabledDependents($identifier);

        $updated = $module->withEnabled(false);
        $this->registry->replace($updated);
        $this->persistEnabledState($identifier, false);

        $this->events->dispatch(new ModuleDisabled($updated));
        $this->activity->log('module.deactivated', [
            'module' => $identifier,
            'version' => $updated->version,
        ]);

        return $updated;
    }

    public function assertDependenciesSatisfied(ModuleDefinition $module): void
    {
        foreach ($module->dependencies as $dependency) {
            if (! $this->registry->has($dependency)) {
                throw ModuleDependencyException::unknownDependency($module->identifier, $dependency);
            }

            if (! $this->registry->isEnabled($dependency)) {
                throw ModuleDependencyException::missingDependency($module->identifier, $dependency);
            }
        }
    }

    public function validateRegisteredDependencies(): void
    {
        foreach ($this->registry->all() as $module) {
            foreach ($module->dependencies as $dependency) {
                if (! $this->registry->has($dependency)) {
                    throw ModuleDependencyException::unknownDependency($module->identifier, $dependency);
                }
            }

            if ($module->enabled) {
                $this->assertDependenciesSatisfied($module);
            }
        }
    }

    private function assertNoEnabledDependents(string $identifier): void
    {
        foreach ($this->registry->enabled() as $candidate) {
            if (in_array($identifier, $candidate->dependencies, true)) {
                throw ModuleDependencyException::dependentEnabled($identifier, $candidate->identifier);
            }
        }
    }

    private function persistEnabledState(string $identifier, bool $enabled): void
    {
        $this->configuration->set("modules.{$identifier}.enabled", $enabled);
    }
}
