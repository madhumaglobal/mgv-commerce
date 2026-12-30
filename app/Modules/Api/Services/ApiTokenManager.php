<?php

namespace App\Modules\Api\Services;

use App\Modules\Api\Contracts\ApiTokenManagerContract;
use App\Modules\Api\Models\ApiToken;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ApiTokenManager implements ApiTokenManagerContract
{
    public function create(Model $tokenable, string $name, array $abilities, ?\DateTimeInterface $expiresAt = null): array
    {
        $plain = (string) config('mgv_api.tokens.prefix', 'mgv_').Str::random((int) config('mgv_api.tokens.bytes', 32) * 2);

        $token = ApiToken::query()->create([
            'tokenable_type' => $tokenable->getMorphClass(),
            'tokenable_id' => $tokenable->getKey(),
            'name' => $name,
            'token_hash' => hash('sha256', $plain),
            'token_prefix' => substr($plain, 0, 12),
            'abilities' => $abilities === [] ? ['*'] : array_values(array_unique($abilities)),
            'expires_at' => $expiresAt,
        ]);

        return ['token' => $token, 'plain_text' => $plain];
    }

    public function findValidPlainTextToken(string $plainTextToken): ?ApiToken
    {
        if ($plainTextToken === '') {
            return null;
        }

        $token = ApiToken::query()
            ->where('token_hash', hash('sha256', $plainTextToken))
            ->first();

        if (! $token || $token->isExpired()) {
            return null;
        }

        return $token;
    }

    public function revoke(ApiToken $token): void
    {
        $token->delete();
    }

    public function touchLastUsed(ApiToken $token): void
    {
        $token->forceFill(['last_used_at' => now()])->save();
    }
}
