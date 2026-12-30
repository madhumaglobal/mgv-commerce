<?php

namespace App\Core\Auth\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('web');

        if (! $user) {
            return redirect()->guest(route('admin.login'));
        }

        if (! $user->can('admin.access')) {
            abort(403, 'Customers and unauthorized users cannot access administration resources.');
        }

        return $next($request);
    }
}
