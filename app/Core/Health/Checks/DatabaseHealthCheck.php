<?php

namespace App\Core\Health\Checks;

use App\Core\Contracts\HealthCheck;
use App\Core\Health\HealthCheckResult;
use Illuminate\Support\Facades\DB;

class DatabaseHealthCheck implements HealthCheck
{
    public function name(): string
    {
        return 'database';
    }

    public function check(): HealthCheckResult
    {
        try {
            DB::connection()->getPdo();
            DB::select('select 1');

            return HealthCheckResult::ok(
                $this->name(),
                'Database connection is healthy.',
                ['connection' => config('database.default')]
            );
        } catch (\Throwable $exception) {
            return HealthCheckResult::failed(
                $this->name(),
                $exception->getMessage()
            );
        }
    }
}
