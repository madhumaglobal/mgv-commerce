<?php

namespace App\Core\Console\Commands;

use App\Core\Health\HealthCheckManager;
use Illuminate\Console\Command;

class HealthCheckCommand extends Command
{
    protected $signature = 'mgv:health';

    protected $description = 'Run MGV Commerce system health checks';

    public function handle(HealthCheckManager $health): int
    {
        $report = $health->run();

        $this->info(sprintf(
            '%s %s — overall status: %s',
            $report->application['name'] ?? 'MGV Commerce',
            $report->application['version'] ?? '',
            strtoupper($report->status)
        ));

        foreach ($report->results as $result) {
            $prefix = $result->passed() ? '<info>OK</info>' : '<error>FAIL</error>';
            $this->line("[{$prefix}] {$result->name}: {$result->message}");
        }

        return $report->healthy() ? self::SUCCESS : self::FAILURE;
    }
}
