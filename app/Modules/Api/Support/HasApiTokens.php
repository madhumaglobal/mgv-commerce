<?php

namespace App\Modules\Api\Support;

use App\Modules\Api\Models\ApiToken;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait HasApiTokens
{
    public function apiTokens(): MorphMany
    {
        return $this->morphMany(ApiToken::class, 'tokenable');
    }
}
