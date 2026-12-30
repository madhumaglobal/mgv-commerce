<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteProLicense extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'product_code',
        'license_key',
        'status',
        'expires_at',
        'checked_at',
        'prefix',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'license_key',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'license_key' => 'encrypted',
            'expires_at' => 'datetime',
            'checked_at' => 'integer',
        ];
    }
}
