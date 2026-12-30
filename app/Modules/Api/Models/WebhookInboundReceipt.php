<?php

namespace App\Modules\Api\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class WebhookInboundReceipt extends Model
{
    use HasUlids;

    protected $fillable = [
        'source',
        'event_id',
        'event_type',
        'payload_hash',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'processed_at' => 'datetime',
        ];
    }
}
