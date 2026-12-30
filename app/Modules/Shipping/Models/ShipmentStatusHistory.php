<?php

namespace App\Modules\Shipping\Models;

use App\Modules\Shipping\Enums\ShipmentStatus;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShipmentStatusHistory extends Model
{
    use HasUlids;

    protected $fillable = [
        'shipment_id',
        'from_status',
        'to_status',
        'actor_type',
        'actor_id',
        'note',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'from_status' => ShipmentStatus::class,
            'to_status' => ShipmentStatus::class,
            'meta' => 'array',
        ];
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }
}
