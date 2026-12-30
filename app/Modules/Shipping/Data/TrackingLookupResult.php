<?php

namespace App\Modules\Shipping\Data;

use App\Modules\Shipping\Enums\ShipmentStatus;

final class TrackingLookupResult
{
    /**
     * @param  array<string, mixed>  $events
     */
    public function __construct(
        public readonly bool $successful,
        public readonly ?ShipmentStatus $status = null,
        public readonly ?string $trackingUrl = null,
        public readonly ?string $message = null,
        public readonly array $events = [],
    ) {}

    public static function unavailable(string $message = 'Live tracking is not available for this provider.'): self
    {
        return new self(successful: false, message: $message);
    }
}
