<?php

namespace App\Modules\Reports\Contracts;

use App\Modules\Reports\Support\ReportPeriod;
use Symfony\Component\HttpFoundation\StreamedResponse;

interface ReportExportContract
{
    public function export(string $report, ReportPeriod $period): StreamedResponse;
}
