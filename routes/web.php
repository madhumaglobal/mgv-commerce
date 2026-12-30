<?php

use App\Core\Health\HealthCheckManager;
use Illuminate\Support\Facades\Route;

Route::get('/mgv/health', function (HealthCheckManager $health) {
    $report = $health->run();

    return response()->json($report->toArray(), $report->healthy() ? 200 : 503);
})->name('mgv.health');
