<?php

namespace App\Modules\Reports\Providers;

use App\Core\Providers\ModuleServiceProvider;
use App\Modules\Reports\Contracts\AnalyticsReportContract;
use App\Modules\Reports\Contracts\ReportExportContract;
use App\Modules\Reports\Services\AnalyticsReportService;
use App\Modules\Reports\Services\ReportCsvService;

class ReportsServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->safeSingleton(AnalyticsReportService::class, AnalyticsReportService::class);
        $this->safeSingleton(AnalyticsReportContract::class, fn ($app) => $app->make(AnalyticsReportService::class));
        $this->safeSingleton(ReportCsvService::class, ReportCsvService::class);
        $this->safeSingleton(ReportExportContract::class, fn ($app) => $app->make(ReportCsvService::class));
    }

    public function boot(): void
    {
        //
    }
}
