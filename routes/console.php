<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Scheduler (run via cron: * * * * * php /path/to/artisan schedule:run)
|--------------------------------------------------------------------------
|
| Shared hosting: prefer queue:work --stop-when-empty from cron instead of a
| long-running worker. See DEPLOYMENT.md and UPGRADE.md.
|
*/

Schedule::command('mgv:health')->dailyAt('03:15')->withoutOverlapping();

// Drain a short batch of queued jobs when QUEUE_CONNECTION is database/redis
// but the host cannot keep `queue:work` running continuously.
Schedule::command('queue:work --stop-when-empty --max-time=50')
    ->everyMinute()
    ->when(fn () => ! in_array(config('queue.default'), ['sync', 'null'], true))
    ->withoutOverlapping();
