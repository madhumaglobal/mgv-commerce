<?php

namespace App\Core\Modules;

use App\Core\Events\ModuleRegistered;
use App\Core\Exceptions\DuplicateModuleException;
use App\Core\Exceptions\ModuleNotFoundException;
use Illuminate\Contracts\Events\Dispatcher;

class ModuleRegistry
{
    /** @var array<string, ModuleDefinition> */
    private array $modules = [];

    public function __construct(
        private readonly Dispatcher $events,
    ) {}

    public function register(ModuleDefinition $module): void
    {
        if ($module->identifier === '') {
            throw new \InvalidArgumentException('Module identifier cannot be empty.');
        }

        if ($this->has($module->identifier)) {
            throw DuplicateModuleException::forIdentifier($module->identifier);
        }

        $this->modules[$module->identifier] = $module;

        $this->events->dispatch(new ModuleRegistered($module));
    }

    /**
     * @param  iterable<ModuleDefinition>  $modules
     */
    public function registerMany(iterable $modules): void
    {
        foreach ($modules as $module) {
            $this->register($module);
        }
    }

    public function has(string $identifier): bool
    {
        return isset($this->modules[$identifier]);
    }

    public function get(string $identifier): ModuleDefinition
    {
        if (! $this->has($identifier)) {
            throw ModuleNotFoundException::forIdentifier($identifier);
        }

        return $this->modules[$identifier];
    }

    /**
     * Replace a registered module definition (used for enable/disable state).
     */
    public function replace(ModuleDefinition $module): void
    {
        if (! $this->has($module->identifier)) {
            throw ModuleNotFoundException::forIdentifier($module->identifier);
        }

        $this->modules[$module->identifier] = $module;
    }

    /**
     * @return array<string, ModuleDefinition>
     */
    public function all(): array
    {
        return $this->modules;
    }

    /**
     * @return array<string, ModuleDefinition>
     */
    public function enabled(): array
    {
        return array_filter(
            $this->modules,
            static fn (ModuleDefinition $module): bool => $module->enabled
        );
    }

    /**
     * @return list<string>
     */
    public function identifiers(): array
    {
        return array_keys($this->modules);
    }

    public function isEnabled(string $identifier): bool
    {
        return $this->has($identifier) && $this->get($identifier)->enabled;
    }

    public function clear(): void
    {
        $this->modules = [];
    }
}
