<?php

namespace App\Modules\Store\Http\Middleware;

use App\Modules\Store\Contracts\StoreSettingsContract;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks cart and checkout for offline stores, whose website is a catalog only.
 */
class EnsureOnlineOrdering
{
    public function __construct(
        private readonly StoreSettingsContract $settings,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($this->settings->current()->sellsOnline()) {
            return $next($request);
        }

        $message = 'Online ordering is not available. Please visit our store to buy.';

        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json(['message' => $message], 403);
        }

        return redirect()->route('storefront.products.index')->with('status', $message);
    }
}
