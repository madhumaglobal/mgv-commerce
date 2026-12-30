<?php

namespace App\Modules\Payments\Enums;

enum PaymentMethod: string
{
    case Cod = 'cod';
    case Card = 'card';
    case Razorpay = 'razorpay';
    case Stripe = 'stripe';
    /** Offline / invoice-style capture used by sample payment extensions. */
    case Offline = 'offline';
    case Cash = 'cash';
    case Upi = 'upi';
    case CardMachine = 'card_machine';

    /**
     * Methods taken in person at the counter, never on the website.
     *
     * @return list<self>
     */
    public static function counter(): array
    {
        return [self::Cash, self::Upi, self::CardMachine];
    }

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Cash',
            self::Upi => 'UPI',
            self::CardMachine => 'Card machine',
            self::Cod => 'Cash on delivery',
            self::Card => 'Card payment',
            self::Razorpay => 'Razorpay',
            self::Stripe => 'Stripe',
            self::Offline => 'Offline / invoice',
        };
    }

    public function requiresOnlineCapture(): bool
    {
        return ! in_array($this, [self::Cod, self::Offline, ...self::counter()], true);
    }
}
