<?php

namespace App\Modules\Checkout\Data;

final class CheckoutAddress
{
    public function __construct(
        public readonly string $name,
        public readonly string $line1,
        public readonly ?string $line2,
        public readonly string $city,
        public readonly ?string $state,
        public readonly string $postalCode,
        public readonly string $countryCode,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     */
    public static function fromArray(array $input): self
    {
        return new self(
            name: trim((string) ($input['name'] ?? '')),
            line1: trim((string) ($input['line1'] ?? '')),
            line2: filled($input['line2'] ?? null) ? trim((string) $input['line2']) : null,
            city: trim((string) ($input['city'] ?? '')),
            state: filled($input['state'] ?? null) ? trim((string) $input['state']) : null,
            postalCode: trim((string) ($input['postal_code'] ?? '')),
            countryCode: strtoupper(trim((string) ($input['country_code'] ?? ''))),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'line1' => $this->line1,
            'line2' => $this->line2,
            'city' => $this->city,
            'state' => $this->state,
            'postal_code' => $this->postalCode,
            'country_code' => $this->countryCode,
        ];
    }
}
