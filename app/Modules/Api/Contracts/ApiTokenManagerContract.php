<?php

namespace App\Modules\Api\Contracts;

use App\Modules\Api\Models\ApiToken;
use Illuminate\Database\Eloquent\Model;

interface ApiTokenManagerContract
{
    /**
     * @param  list<string>  $abilities
     * @return array{token: ApiToken, plain_text: string}
     */
    public function create(Model $tokenable, string $name, array $abilities, ?\DateTimeInterface $expiresAt = null): array;

    public function findValidPlainTextToken(string $plainTextToken): ?ApiToken;

    public function revoke(ApiToken $token): void;

    public function touchLastUsed(ApiToken $token): void;
}
