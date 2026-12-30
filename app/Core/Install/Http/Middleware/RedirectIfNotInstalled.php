<?php

namespace App\Core\Install\Http\Middleware;

use App\Core\Install\InstallationLock;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Optionally force the storefront through the installer when not installed.
 * Applied to the application home route only — not a global lockout of all assets.
 */
class RedirectIfNotInstalled
{
    public function __construct(
        private readonly InstallationLock $lock,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->lock->installed() && ! $request->is('install', 'install/*', 'up', 'mgv/health')) {
            return redirect()->route('install.welcome');
        }

        return $next($request);
    }
}
