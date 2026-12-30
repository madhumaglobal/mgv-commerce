<?php

namespace App\Modules\Customers\Http\Middleware;

use App\Modules\Customers\Services\CustomerAccountPolicy;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * While customer login is off, sign customers out and hide the account pages.
 */
class EnforceCustomerLoginSetting
{
    public function __construct(
        private readonly CustomerAccountPolicy $policy,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('admin', 'admin/*', 'install', 'install/*', 'up', 'mgv/health', 'storage/*')
            || $this->policy->loginEnabled()) {
            return $next($request);
        }

        if (Auth::guard('customer')->check()) {
            Auth::guard('customer')->logout();
        }

        abort_if($request->is('account', 'account/*', 'email/verify'), 404);

        return $next($request);
    }
}
