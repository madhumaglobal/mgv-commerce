<?php

namespace App\Core\Contracts;

use App\Core\Health\HealthCheckResult;

interface HealthCheck
{
    public function name(): string;

    public function check(): HealthCheckResult;
}
