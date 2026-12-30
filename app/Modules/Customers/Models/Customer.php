<?php

namespace App\Modules\Customers\Models;

use App\Modules\Api\Support\HasApiTokens;
use App\Modules\Customers\Database\Factories\CustomerFactory;
use App\Modules\Customers\Services\CustomerAccountPolicy;
use App\Modules\Customers\Support\CustomerContactNormalizer;
use App\Modules\Orders\Models\Order;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Customer extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<CustomerFactory> */
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'password',
        'is_active',
        'phone',
        'notes',
        'meta',
        'email_verified_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'notes',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
            'meta' => 'array',
            'deleted_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Customer $customer): void {
            if ($customer->isDirty('email')) {
                $customer->email = filled($customer->email)
                    ? CustomerContactNormalizer::email($customer->email)
                    : null;
            }

            if ($customer->isDirty('name')) {
                $customer->name = CustomerContactNormalizer::name($customer->name);
            }

            if ($customer->isDirty('phone') || ($customer->phone_normalized === null && filled($customer->phone))) {
                $customer->phone = CustomerContactNormalizer::phone($customer->phone);
                $customer->phone_normalized = CustomerContactNormalizer::phoneKey($customer->phone);
            }
        });
    }

    protected static function newFactory(): CustomerFactory
    {
        return CustomerFactory::new();
    }

    public function isActive(): bool
    {
        return (bool) $this->is_active && $this->deleted_at === null;
    }

    public function hasVerifiedEmail(): bool
    {
        if (! app(CustomerAccountPolicy::class)->requiresEmailVerification()) {
            return true;
        }

        return ! is_null($this->email_verified_at);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(CustomerAddress::class);
    }

    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(CustomerGroup::class, 'customer_group_customer');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function defaultBillingAddress(): ?CustomerAddress
    {
        return $this->addresses->firstWhere('is_default_billing', true)
            ?? $this->addresses->first();
    }

    public function defaultShippingAddress(): ?CustomerAddress
    {
        return $this->addresses->firstWhere('is_default_shipping', true)
            ?? $this->addresses->first();
    }

    /**
     * Privacy-safe payload for storefront/account JSON (no secrets or admin notes).
     *
     * @return array<string, mixed>
     */
    public function toPublicArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'email_verified' => ! is_null($this->email_verified_at),
        ];
    }
}
