<?php

namespace App\Modules\Store\Enums;

enum StoreType: string
{
    case Both = 'both';
    case Online = 'online';
    case Offline = 'offline';

    public function label(): string
    {
        return match ($this) {
            self::Both => 'Online and offline',
            self::Online => 'Online store',
            self::Offline => 'Offline store',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Both => 'Sell on the website and at the counter. All menu items are shown.',
            self::Online => 'Sell on the website only. Counter sales are hidden from the menu.',
            self::Offline => 'Sell at the counter only. The website shows your catalog without cart or checkout.',
        };
    }

    public function sellsOnline(): bool
    {
        return $this !== self::Offline;
    }

    /**
     * Admin navigation keys hidden until the store saves its own menu.
     *
     * @return list<string>
     */
    public function hiddenNavigation(): array
    {
        return match ($this) {
            self::Both => [],
            self::Online => ['counter-sale'],
            self::Offline => ['pages', 'banners', 'homepage', 'promotions', 'shipping', 'payments', 'cod', 'themes'],
        };
    }
}
