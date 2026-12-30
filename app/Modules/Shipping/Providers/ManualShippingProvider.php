<?php

namespace App\Modules\Shipping\Providers;

use App\Modules\Shipping\Contracts\ShippingProviderInterface;
use App\Modules\Shipping\Data\ShipmentProviderRequest;
use App\Modules\Shipping\Data\ShipmentProviderResult;
use App\Modules\Shipping\Data\TrackingLookupResult;
use App\Modules\Shipping\Models\Shipment;

/**
 * v1.0 manual fulfillment — no external carrier API.
 * Tracking is entered by admins and stored locally.
 */
class ManualShippingProvider implements ShippingProviderInterface
{
    public const KEY = 'manual';

    public function key(): string
    {
        return self::KEY;
    }

    public function name(): string
    {
        return 'Manual';
    }

    public function supportsLabelPurchase(): bool
    {
        return false;
    }

    public function supportsLiveTracking(): bool
    {
        return false;
    }

    public function createShipment(ShipmentProviderRequest $request): ShipmentProviderResult
    {
        return ShipmentProviderResult::success(
            trackingNumber: $request->trackingNumber,
            trackingUrl: $request->trackingUrl,
            providerReference: null,
            meta: [
                'provider' => $this->key(),
                'mode' => 'manual',
            ],
        );
    }

    public function track(Shipment $shipment): TrackingLookupResult
    {
        return TrackingLookupResult::unavailable(
            'Manual shipments do not poll an external carrier. Update status in admin when the package moves.'
        );
    }
}
