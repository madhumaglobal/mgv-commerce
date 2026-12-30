<?php

namespace App\Modules\Customers\Services;

use App\Modules\Store\Contracts\StoreSettingsContract;

class CustomerAccountPolicy
{
    public function loginEnabled(): bool
    {
        return (bool) ($this->settings()['login_enabled'] ?? true);
    }

    public function registrationEnabled(): bool
    {
        return $this->loginEnabled() && (bool) ($this->settings()['registration_enabled'] ?? true);
    }

    public function requiresEmailVerification(): bool
    {
        return (bool) ($this->settings()['require_email_verification'] ?? true);
    }

    public function allowsGuestAccounts(): bool
    {
        return (bool) ($this->settings()['allow_guest_accounts'] ?? true);
    }

    /**
     * @return array<string, mixed>
     */
    private function settings(): array
    {
        try {
            return app(StoreSettingsContract::class)->current()->customers ?? [];
        } catch (\Throwable) {
            return [];
        }
    }
}
