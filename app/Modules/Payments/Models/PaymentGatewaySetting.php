<?php

namespace App\Modules\Payments\Models;

use App\Modules\Payments\Enums\PaymentMode;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class PaymentGatewaySetting extends Model
{
    use HasUlids;

    protected $fillable = [
        'gateway',
        'is_enabled',
        'mode',
        'credentials',
        'settings',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'mode' => PaymentMode::class,
            'settings' => 'array',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function decryptedCredentials(): array
    {
        $raw = $this->attributes['credentials'] ?? null;

        if (! is_string($raw) || $raw === '') {
            return [];
        }

        try {
            $decoded = json_decode(Crypt::decryptString($raw), true);

            return is_array($decoded) ? $decoded : [];
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @param  array<string, mixed>  $credentials
     */
    public function setCredentialsAttribute(?array $credentials): void
    {
        if ($credentials === null || $credentials === []) {
            $this->attributes['credentials'] = null;

            return;
        }

        $this->attributes['credentials'] = Crypt::encryptString(json_encode($credentials));
    }

    /**
     * Masked view for admin UI — never exposes secret values.
     *
     * @param  list<string>  $secretKeys
     * @return array<string, mixed>
     */
    public function maskedCredentials(array $secretKeys = []): array
    {
        $credentials = $this->decryptedCredentials();
        $masked = [];

        foreach ($credentials as $key => $value) {
            $isSecret = in_array($key, $secretKeys, true)
                || str_contains(strtolower((string) $key), 'secret')
                || str_contains(strtolower((string) $key), 'password')
                || str_contains(strtolower((string) $key), 'token');

            $masked[$key] = $isSecret
                ? (filled($value) ? '••••••••' : '')
                : $value;
        }

        return $masked;
    }
}
