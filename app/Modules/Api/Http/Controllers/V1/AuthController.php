<?php

namespace App\Modules\Api\Http\Controllers\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Api\Contracts\ApiTokenManagerContract;
use App\Modules\Api\Http\Requests\IssueTokenRequest;
use App\Modules\Api\Models\ApiToken;
use App\Modules\Api\Services\ApiScopePolicy;
use App\Modules\Api\Support\ApiResponse;
use App\Modules\Customers\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use InvalidArgumentException;

class AuthController extends Controller
{
    public function __construct(
        private readonly ApiTokenManagerContract $tokens,
        private readonly ApiScopePolicy $scopes,
    ) {}

    public function storeAdminToken(IssueTokenRequest $request): JsonResponse
    {
        $validated = $request->validated();

        /** @var User|null $user */
        $user = User::query()->where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return ApiResponse::error('Invalid credentials.', 401, code: 'invalid_credentials');
        }

        if (! $user->isActive()) {
            return ApiResponse::error('User account is inactive.', 403, code: 'inactive');
        }

        try {
            $abilities = $this->scopes->resolveForAdmin($user, $validated['scopes'] ?? null);
        } catch (InvalidArgumentException $exception) {
            return ApiResponse::error($exception->getMessage(), 403, code: 'insufficient_privilege');
        }

        if ($abilities === []) {
            return ApiResponse::error('No API scopes available for this account.', 403, code: 'insufficient_scope');
        }

        return $this->issueTokenResponse($user, $validated, $abilities);
    }

    public function storeCustomerToken(IssueTokenRequest $request): JsonResponse
    {
        $validated = $request->validated();

        /** @var Customer|null $customer */
        $customer = Customer::query()->where('email', $validated['email'])->first();

        if (! $customer || ! Hash::check($validated['password'], $customer->password)) {
            return ApiResponse::error('Invalid credentials.', 401, code: 'invalid_credentials');
        }

        if (! $customer->isActive()) {
            return ApiResponse::error('Customer account is inactive.', 403, code: 'inactive');
        }

        try {
            $abilities = $this->scopes->resolveForCustomer($customer, $validated['scopes'] ?? null);
        } catch (InvalidArgumentException $exception) {
            return ApiResponse::error($exception->getMessage(), 403, code: 'insufficient_scope');
        }

        return $this->issueTokenResponse($customer, $validated, $abilities);
    }

    public function me(Request $request): JsonResponse
    {
        /** @var ApiToken|null $apiToken */
        $apiToken = $request->attributes->get('api_token');
        $user = $request->user();

        if (! $user || ! $apiToken instanceof ApiToken) {
            return ApiResponse::error('Unauthenticated.', 401, code: 'unauthenticated');
        }

        if ($user instanceof User) {
            $profile = [
                'type' => 'admin',
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ];
        } elseif ($user instanceof Customer) {
            $profile = array_merge($user->toPublicArray(), ['type' => 'customer']);
        } else {
            return ApiResponse::error('Invalid token owner.', 401, code: 'invalid_token');
        }

        return ApiResponse::success([
            'profile' => $profile,
            'scopes' => $apiToken->abilities ?? [],
            'token' => [
                'name' => $apiToken->name,
                'expires_at' => $apiToken->expires_at?->toIso8601String(),
                'last_used_at' => $apiToken->last_used_at?->toIso8601String(),
            ],
        ]);
    }

    public function destroy(Request $request): JsonResponse
    {
        /** @var ApiToken|null $apiToken */
        $apiToken = $request->attributes->get('api_token');

        if (! $apiToken instanceof ApiToken) {
            return ApiResponse::error('Unauthenticated.', 401, code: 'unauthenticated');
        }

        $this->tokens->revoke($apiToken);

        return ApiResponse::noContent();
    }

    /**
     * @param  array<string, mixed>  $validated
     * @param  list<string>  $abilities
     */
    private function issueTokenResponse(User|Customer $tokenable, array $validated, array $abilities): JsonResponse
    {
        $name = (string) ($validated['name'] ?? 'API token');
        $days = (int) ($validated['expires_days'] ?? config('mgv_api.tokens.default_expiration_days', 30));
        $expiresAt = Carbon::now()->addDays(max(1, $days));

        ['token' => $token, 'plain_text' => $plain] = $this->tokens->create(
            $tokenable,
            $name,
            $abilities,
            $expiresAt,
        );

        return ApiResponse::created([
            'token' => $plain,
            'token_id' => $token->id,
            'abilities' => $token->abilities ?? [],
            'expires_at' => $token->expires_at?->toIso8601String(),
        ]);
    }
}
