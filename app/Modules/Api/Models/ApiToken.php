<?php

namespace App\Modules\Api\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ApiToken extends Model
{
    use HasUlids;

    protected $fillable = [
        'tokenable_type',
        'tokenable_id',
        'name',
        'token_hash',
        'token_prefix',
        'abilities',
        'last_used_at',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'abilities' => 'array',
            'last_used_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function tokenable(): MorphTo
    {
        return $this->morphTo();
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /**
     * @param  list<string>|string  $abilities
     */
    public function can(string|array $abilities): bool
    {
        $abilities = (array) $abilities;
        $granted = $this->abilities ?? [];

        if (in_array('*', $granted, true)) {
            return true;
        }

        foreach ($abilities as $ability) {
            if (in_array($ability, $granted, true)) {
                return true;
            }
        }

        return false;
    }
}
