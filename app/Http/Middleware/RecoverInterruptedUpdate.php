<?php

namespace App\Http\Middleware;

use App\Core\Upgrade\ReleaseUpdater;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class RecoverInterruptedUpdate
{
    public function __construct(
        private readonly ReleaseUpdater $updater,
    ) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        try {
            $this->updater->recoverIfNeeded();
        } catch (Throwable) {
            // The next admin page can try the restore again.
        }

        return $next($request);
    }
}
