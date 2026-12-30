<?php

namespace App\Core\Health\Checks;

use App\Core\Contracts\HealthCheck;
use App\Core\Health\HealthCheckResult;
use App\Core\Version\ApplicationVersion;

class ApplicationHealthCheck implements HealthCheck
{
    public function __construct(
        private readonly ApplicationVersion $version,
    ) {}

    public function name(): string
    {
        return 'application';
    }

    public function check(): HealthCheckResult
    {
        return HealthCheckResult::ok(
            $this->name(),
            'Application is bootstrapped.',
            $this->version->toArray()
        );
    }
}
