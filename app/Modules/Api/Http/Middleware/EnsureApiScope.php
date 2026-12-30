<?php

namespace App\Modules\Api\Http\Middleware;

use App\Modules\Api\Models\ApiToken;
use App\Modules\Api\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureApiScope
{
    public function handle(Request $request, Closure $next, string ...$scopes): Response
    {
        /** @var ApiToken|null $token */
        $token = $request->attributes->get('api_token');

        if (! $token instanceof ApiToken) {
            return ApiResponse::error('Unauthenticated.', 401, code: 'unauthenticated');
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
