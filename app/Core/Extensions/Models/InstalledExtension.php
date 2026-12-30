<?php

namespace App\Core\Extensions\Models;

use App\Core\Extensions\Enums\ExtensionStatus;
use App\Core\Extensions\Enums\ExtensionType;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class InstalledExtension extends Model
{
    use HasUlids;

    protected $table = 'mgv_extensions';

    protected $fillable = [
        'identifier',
        'package_name',
        'name',
        'version',
        'type',
        'status',
        'provider',
        'path',
        'manifest',
        'config',
        'last_error',
        'installed_at',
        'activated_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => ExtensionType::class,
            'status' => ExtensionStatus::class,
            'manifest' => 'array',
            'config' => 'array',
            'installed_at' => 'datetime',
            'activated_at' => 'datetime',
        ];
    }

    public function isActive(): bool
    {
        return $this->status === ExtensionStatus::Active;
    }

    public function isInstalled(): bool
    {
        return in_array($this->status, [ExtensionStatus::Installed, ExtensionStatus::Active], true);
    }
}
