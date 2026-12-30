<?php

namespace App\Modules\Payments\Models;

use App\Modules\Payments\Enums\PaymentEventType;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentEvent extends Model
{
    use HasUlids;

    protected $fillable = [
        'payment_id',
        'type',
        'message',
        'payload',
    ];

    protected function casts(): array
    {
        return [
            'type' => PaymentEventType::class,
            'payload' => 'array',
        ];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}
