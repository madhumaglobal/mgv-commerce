<?php

namespace App\Core\Auth\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next, string $guard = 'web'): Response
    {
        $user = Auth::guard($guard)->user();

        if ($user && method_exists($user, 'isActive') && ! $user->isActive()) {
            Auth::guard($guard)->logout();

            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            $loginRoute = $guard === 'customer' ? 'customer.login' : 'admin.login';

            return redirect()
                ->route($loginRoute)
                ->withErrors(['email' => 'This account has been deactivated.']);
        }

        return $next($request);
    }
}
