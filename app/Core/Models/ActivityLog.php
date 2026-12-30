<?php

namespace App\Core\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    protected $table = 'mgv_activity_logs';

    protected $fillable = [
        'action',
        'description',
        'context',
        'causer_type',
        'causer_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'context' => 'array',
        ];
    }
}
