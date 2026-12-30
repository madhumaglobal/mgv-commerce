<x-mail::message>
# Shipment update

@if ($order)
Your order **{{ $order->number }}** has a shipment update.
@endif

**Status:** {{ $shipment->status->label() }}

@if ($shipment->provider_name)
**Carrier / provider:** {{ $shipment->provider_name }}
@endif

@if ($shipment->method_name)
**Method:** {{ $shipment->method_name }}
@endif

@if ($shipment->tracking_number)
**Tracking number:** {{ $shipment->tracking_number }}
@endif

@if ($shipment->resolvedTrackingUrl())
<x-mail::button :url="$shipment->resolvedTrackingUrl()">
Track package
</x-mail::button>
@endif

@if ($shipment->shipment_date)
**Shipment date:** {{ $shipment->shipment_date->toFormattedDateString() }}
@endif

@if ($shipment->notes)
**Note:** {{ $shipment->notes }}
@endif

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
