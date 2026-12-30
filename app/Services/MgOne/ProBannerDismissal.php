<?php

namespace App\Services\MgOne;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Cookie;

class ProBannerDismissal
{
    public const COOKIE = 'mgv_pro_banner_dismissed_on';

    public function isDismissedForToday(?Request $request = null): bool
    {
        $request ??= request();

        return $request->cookie(self::COOKIE) === $this->today();
    }

    public function cookie(): Cookie
    {
        return cookie(
            self::COOKIE,
            $this->today(),
            $this->minutesUntilEndOfDay(),
        );
    }

    public function today(): string
    {
        return now($this->timezone())->toDateString();
    }

    private function timezone(): string
    {
        return (string) config('mgv.store.timezone', config('app.timezone', 'UTC'));
    }

    private function minutesUntilEndOfDay(): int
    {
        $now = now($this->timezone());

        return max(1, (int) ceil($now->diffInSeconds($now->copy()->endOfDay()) / 60));
    }
}
