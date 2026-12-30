<?php

namespace App\Core\Health;

use App\Core\Contracts\HealthCheck;
use App\Core\Version\ApplicationVersion;
use Illuminate\Contracts\Container\Container;

class HealthCheckManager
{
    public function __construct(
        private readonly Container $container,
        private readonly ApplicationVersion $version,
    ) {}

    public function run(): HealthReport
    {
        $results = [];

        foreach ($this->checks() as $check) {
            try {
                $results[] = $check->check();
            } catch (\Throwable $exception) {
                $results[] = HealthCheckResult::failed(
                    $check->name(),
                    $exception->getMessage()
                );
            }
        }

        $failed = array_filter(
            $results,
            static fn (HealthCheckResult $result): bool => ! $result->passed()
        );

        return new HealthReport(
            status: $failed === [] ? 'ok' : 'failed',
            results: $results,
            application: $this->version->toArray(),
        );
    }

    /**
     * @return list<HealthCheck>
     */
    private function checks(): array
    {
        $checks = [];

        foreach (config('mgv.health.checks', []) as $class) {
            $check = $this->container->make($class);

            if (! $check instanceof HealthCheck) {
                throw new \InvalidArgumentException(
                    "Health check [{$class}] must implement ".HealthCheck::class
                );
            }

            $checks[] = $check;
        }

        return $checks;
    }
}
