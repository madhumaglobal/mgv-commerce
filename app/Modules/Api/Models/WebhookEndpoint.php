<?php

namespace App\Modules\Api\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Crypt;

class WebhookEndpoint extends Model
{
    use HasUlids;

    protected $fillable = [
        'name',
        'url',
        'secret',
        'events',
        'is_active',
        'meta',
    ];

    protected $hidden = [
        'secret',
    ];

    protected function casts(): array
    {
        return [
            'events' => 'array',
            'is_active' => 'boolean',
            'meta' => 'array',
        ];
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(WebhookDelivery::class);
    }

    public function setSecretAttribute(string $value): void
    {
        $this->attributes['secret'] = Crypt::encryptString($value);
    }

    public function plainSecret(): string
    {
        return Crypt::decryptString($this->attributes['secret']);
    }

    public function listensFor(string $eventType): bool
    {
        $events = $this->events ?? [];

        return in_array('*', $events, true) || in_array($eventType, $events, true);
    }
}
