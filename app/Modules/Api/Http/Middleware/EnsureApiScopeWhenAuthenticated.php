<?php

namespace App\Modules\Api\Http\Middleware;

use App\Modules\Api\Models\ApiToken;
use App\Modules\Api\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * When a Bearer token is present, require the given scopes. Guests (no token) pass through.
 */
class EnsureApiScopeWhenAuthenticated
{
    public function handle(Request $request, Closure $next, string ...$scopes): Response
    {
        /** @var ApiToken|null $token */
        $token = $request->attributes->get('api_token');

        if (! $token instanceof ApiToken) {
            return $next($request);
        }

        if ($scopes === [] || $token->can($scopes)) {
            return $next($request);
        }

        return ApiResponse::error(
            'Missing required API scope.',
            403,
            ['required' => $scopes],
            code: 'insufficient_scope',
        );
    }
}
