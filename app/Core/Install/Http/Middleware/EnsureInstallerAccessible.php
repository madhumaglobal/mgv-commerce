<?php

namespace App\Core\Install\Http\Middleware;

use App\Core\Install\InstallationLock;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureInstallerAccessible
{
    public function __construct(
        private readonly InstallationLock $lock,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($this->lock->installed()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'MGV Commerce is already installed.',
                ], 403);
            }

            return redirect('/')->with('error', 'MGV Commerce is already installed.');
        }

        return $next($request);
    }
}
