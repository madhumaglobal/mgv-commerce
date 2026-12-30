<?php

namespace App\Modules\Shipping\Contracts;

use App\Modules\Shipping\Data\ShipmentProviderRequest;
use App\Modules\Shipping\Data\ShipmentProviderResult;
use App\Modules\Shipping\Data\TrackingLookupResult;
use App\Modules\Shipping\Models\Shipment;

/**
 * Extension contract for external shipping carriers (Shiprocket, EasyPost, etc.).
 *
 * v1.0 ships with ManualShippingProvider only. Extensions register additional
 * providers through ShippingProviderRegistry — never call carriers from controllers.
 */
interface ShippingProviderInterface
{
    public function key(): string;

    public function name(): string;

    public function supportsLabelPurchase(): bool;

    public function supportsLiveTracking(): bool;

    /**
     * Optional carrier-side create/label step. Manual provider is a no-op that
     * echoes local tracking fields back into ShipmentProviderResult.
     */
    public function createShipment(ShipmentProviderRequest $request): ShipmentProviderResult;

    public function track(Shipment $shipment): TrackingLookupResult;
}
