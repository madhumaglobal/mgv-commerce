<?php

namespace App\Modules\Store\Http\Middleware;

use App\Modules\Store\Contracts\StoreSettingsContract;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectIfStoreMaintenance
{
    public function __construct(
        private readonly StoreSettingsContract $settings,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('admin', 'admin/*', 'install', 'install/*', 'up', 'mgv/health', 'storage/*')) {
            return $next($request);
        }

        try {
            if (! $this->settings->isMaintenanceMode()) {
                return $next($request);
            }

            $maintenance = $this->settings->current()->maintenance;
        } catch (\Throwable) {
            return $next($request);
        }

        $allowAdmin = (bool) ($maintenance['allow_admin_access'] ?? true);

        if ($allowAdmin && $request->user('web')) {
            return $next($request);
        }

        return response()->view('store.maintenance', [
            'message' => $maintenance['message'] ?? 'We are performing scheduled maintenance.',
            'storeName' => $this->settings->current()->name,
        ], 503);
    }
}
