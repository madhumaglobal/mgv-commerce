<?php

namespace App\Modules\Api\Http\Middleware;

use App\Models\User;
use App\Modules\Api\Contracts\ApiTokenManagerContract;
use App\Modules\Api\Support\ApiResponse;
use App\Modules\Customers\Models\Customer;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiToken
{
    public function __construct(private readonly ApiTokenManagerContract $tokens) {}

    public function handle(Request $request, Closure $next, string $mode = 'required'): Response
    {
        $plain = $this->bearerToken($request);

        if ($plain === null) {
            if ($mode === 'optional') {
                return $next($request);
            }

            return ApiResponse::error('Unauthenticated.', 401, code: 'unauthenticated');
        }

        $token = $this->tokens->findValidPlainTextToken($plain);

        if (! $token) {
            return ApiResponse::error('Invalid or expired API token.', 401, code: 'invalid_token');
        }

        $tokenable = $token->tokenable;

        if ($tokenable instanceof User) {
            if (! $tokenable->isActive()) {
                return ApiResponse::error('User account is inactive.', 403, code: 'inactive');
            }
            Auth::guard('web')->setUser($tokenable);
            $request->setUserResolver(fn () => $tokenable);
        } elseif ($tokenable instanceof Customer) {
            if (! $tokenable->isActive()) {
                return ApiResponse::error('Customer account is inactive.', 403, code: 'inactive');
            }
            Auth::guard('customer')->setUser($tokenable);
            $request->setUserResolver(fn () => $tokenable);
        } else {
            return ApiResponse::error('Invalid token owner.', 401, code: 'invalid_token');
        }

        $this->tokens->touchLastUsed($token);
        $request->attributes->set('api_token', $token);

        return $next($request);
    }

    private function bearerToken(Request $request): ?string
    {
        $header = $request->header('Authorization', '');

        if (preg_match('/^Bearer\s+(\S+)$/i', $header, $matches) === 1) {
            return $matches[1];
        }

        return null;
    }
}
