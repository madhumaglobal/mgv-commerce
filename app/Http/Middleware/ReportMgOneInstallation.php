<?php

namespace App\Http\Middleware;

use App\Services\MgOne\InstallationReport;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class ReportMgOneInstallation
{
    public function __construct(
        private readonly InstallationReport $installations,
    ) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        try {
            $this->installations->report();
        } catch (Throwable) {
            // The store keeps running if Madhuma Global cannot be reached.
        }

        return $next($request);
    }
}
