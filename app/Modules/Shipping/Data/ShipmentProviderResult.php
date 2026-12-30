<?php

namespace App\Modules\Shipping\Data;

final class ShipmentProviderResult
{
    /**
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        public readonly bool $successful,
        public readonly ?string $trackingNumber = null,
        public readonly ?string $trackingUrl = null,
        public readonly ?string $providerReference = null,
        public readonly ?string $message = null,
        public readonly array $meta = [],
    ) {}

    public static function success(
        ?string $trackingNumber = null,
        ?string $trackingUrl = null,
        ?string $providerReference = null,
        array $meta = [],
    ): self {
        return new self(
            successful: true,
            trackingNumber: $trackingNumber,
            trackingUrl: $trackingUrl,
            providerReference: $providerReference,
            meta: $meta,
        );
    }

    public static function failure(string $message, array $meta = []): self
    {
        return new self(successful: false, message: $message, meta: $meta);
    }
}
