<?php

namespace App\Core\Health\Checks;

use App\Core\Contracts\HealthCheck;
use App\Core\Health\HealthCheckResult;
use App\Core\Modules\ModuleManager;
use App\Core\Modules\ModuleRegistry;

class ModulesHealthCheck implements HealthCheck
{
    public function __construct(
        private readonly ModuleRegistry $registry,
        private readonly ModuleManager $manager,
    ) {}

    public function name(): string
    {
        return 'modules';
    }

    public function check(): HealthCheckResult
    {
        try {
            $this->manager->validateRegisteredDependencies();

            return HealthCheckResult::ok(
                $this->name(),
                'Module registry dependencies are valid.',
                [
                    'registered' => count($this->registry->all()),
                    'enabled' => count($this->registry->enabled()),
                ]
            );
        } catch (\Throwable $exception) {
            return HealthCheckResult::failed(
                $this->name(),
                $exception->getMessage(),
                [
                    'registered' => count($this->registry->all()),
                    'enabled' => count($this->registry->enabled()),
                ]
            );
        }
    }
}
