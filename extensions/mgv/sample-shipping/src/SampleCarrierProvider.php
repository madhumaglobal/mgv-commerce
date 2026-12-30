<?php

namespace Mgv\SampleShipping;

use App\Modules\Shipping\Contracts\ShippingProviderInterface;
use App\Modules\Shipping\Data\ShipmentProviderRequest;
use App\Modules\Shipping\Data\ShipmentProviderResult;
use App\Modules\Shipping\Data\TrackingLookupResult;
use App\Modules\Shipping\Models\Shipment;

class SampleCarrierProvider implements ShippingProviderInterface
{
    public const KEY = 'sample_carrier';

    public function key(): string
    {
        return self::KEY;
    }

    public function name(): string
    {
        return 'Sample Carrier';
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
            providerReference: 'sample_'.$request->order->id,
            meta: [
                'provider' => $this->key(),
                'mode' => 'sample',
                'items' => count($request->items),
            ],
        );
    }

    public function track(Shipment $shipment): TrackingLookupResult
    {
        return TrackingLookupResult::unavailable(
            'Sample Carrier does not provide live tracking. Use the tracking number entered at shipment creation.',
        );
    }
}
