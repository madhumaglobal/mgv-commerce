<?php

namespace App\Modules\Api\Models;

use App\Modules\Api\Enums\WebhookDeliveryStatus;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WebhookDelivery extends Model
{
    use HasUlids;

    protected $fillable = [
        'webhook_endpoint_id',
        'event_type',
        'event_id',
        'payload',
        'status',
        'attempt_count',
        'max_attempts',
        'next_retry_at',
        'response_status',
        'response_body',
        'last_error',
        'delivered_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'status' => WebhookDeliveryStatus::class,
            'attempt_count' => 'integer',
            'max_attempts' => 'integer',
            'next_retry_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    public function endpoint(): BelongsTo
    {
        return $this->belongsTo(WebhookEndpoint::class, 'webhook_endpoint_id');
    }

    public function shouldRetry(): bool
    {
        return $this->status === WebhookDeliveryStatus::Pending
            && $this->attempt_count < $this->max_attempts;
    }
}
