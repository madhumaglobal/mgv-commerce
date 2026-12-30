@extends('theme::layouts.account')

@section('account')
    <div>
        <p class="text-sm text-sf-muted"><a href="{{ route('customer.orders.index') }}" class="hover:text-sf-accent">Back to orders</a></p>
        <h1 class="sf-page-title mt-2">Order {{ $order->number }}</h1>
        <p class="mt-2 text-sf-muted">
            {{ $order->status->label() }} · Payment {{ $order->payment_status->label() }}
            @if (config('mgv.store.shipments_enabled', true) && $order->shipmentStatus())
                · Shipment {{ $order->shipmentStatus()->label() }}
            @endif
        </p>

        <div class="sf-card mt-6 space-y-3 p-6">
            <h2 class="text-lg font-semibold">Items</h2>
            @foreach ($order->items as $item)
                <div class="flex justify-between gap-3 border-b border-sf-line pb-3 text-sm">
                    <div>
                        <div class="font-medium">{{ $item->name }} × {{ $item->formattedQuantity() }}</div>
                        @if ($item->sku)<div class="text-sf-muted">{{ $item->sku }}</div>@endif
                    </div>
                    <div>{{ $currencySymbol }}{{ \App\Core\Support\Money::format($item->line_total) }}</div>
                </div>
            @endforeach
            <dl class="space-y-1 text-sm">
                <div class="flex justify-between"><dt class="text-sf-muted">Subtotal</dt><dd>{{ $currencySymbol }}{{ \App\Core\Support\Money::format($order->subtotal) }}</dd></div>
                <div class="flex justify-between"><dt class="text-sf-muted">Tax</dt><dd>{{ $currencySymbol }}{{ \App\Core\Support\Money::format($order->snapshottedTaxTotal()) }}</dd></div>
                <div class="flex justify-between"><dt class="text-sf-muted">Shipping</dt><dd>{{ $currencySymbol }}{{ \App\Core\Support\Money::format($order->shipping_total) }}</dd></div>
                <div class="flex justify-between font-semibold"><dt>Total</dt><dd>{{ $currencySymbol }}{{ \App\Core\Support\Money::format($order->grand_total) }}</dd></div>
            </dl>
        </div>

        @if (config('mgv.store.shipments_enabled', true))
        <div class="sf-card mt-6 space-y-4 p-6">
            <h2 class="text-lg font-semibold">Shipments</h2>
            @forelse ($order->shipments->sortBy('sequence') as $shipment)
                <div class="border-b border-sf-line pb-4 text-sm last:border-0 last:pb-0">
                    <div class="font-medium">Shipment #{{ $shipment->sequence }} · {{ $shipment->status->label() }}</div>
                    <div class="mt-1 text-sf-muted">
                        @if ($shipment->provider_name){{ $shipment->provider_name }} · @endif
                        {{ $shipment->method_name ?: 'Shipping' }}
                    </div>
                    @if ($shipment->tracking_number)
                        <p class="mt-2">Tracking: <span class="font-medium">{{ $shipment->tracking_number }}</span></p>
                    @endif
                    @if ($shipment->resolvedTrackingUrl())
                        <p class="mt-1"><a href="{{ $shipment->resolvedTrackingUrl() }}" class="text-sf-accent hover:underline" target="_blank" rel="noopener">Track package</a></p>
                    @endif
                    @if ($shipment->shipment_date)
                        <p class="mt-1 text-sf-muted">Shipped {{ $shipment->shipment_date->toFormattedDateString() }}</p>
                    @endif
                    @if ($shipment->notes)
                        <p class="mt-2">{{ $shipment->notes }}</p>
                    @endif
                    @if ($shipment->items->isNotEmpty())
                        <ul class="mt-2 space-y-1 text-sf-muted">
                            @foreach ($shipment->items as $shipItem)
                                <li>{{ $shipItem->orderItem?->name ?? 'Item' }} × {{ \App\Core\Support\Quantity::label($shipItem->quantity, $shipItem->orderItem?->quantityUnit()) }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @empty
                <p class="text-sm text-sf-muted">No shipment updates yet.</p>
            @endforelse
        </div>
        @endif

        <div class="mt-6 grid gap-4 md:grid-cols-2">
            <div class="sf-card p-6 text-sm">
                <h2 class="mb-2 font-semibold">Billing</h2>
                <p>{{ $order->billing_address['name'] ?? $order->customer_name }}</p>
                <p>{{ $order->billing_address['line1'] ?? '' }}</p>
                <p>{{ ($order->billing_address['city'] ?? '').' '.($order->billing_address['postal_code'] ?? '') }}</p>
            </div>
            <div class="sf-card p-6 text-sm">
                <h2 class="mb-2 font-semibold">Shipping</h2>
                <p>{{ $order->shipping_address['name'] ?? $order->customer_name }}</p>
                <p>{{ $order->shipping_address['line1'] ?? '' }}</p>
                <p>{{ ($order->shipping_address['city'] ?? '').' '.($order->shipping_address['postal_code'] ?? '') }}</p>
            </div>
        </div>

        @if ($order->invoice_number)
            <p class="mt-4 text-sm">
                <a href="{{ route('customer.orders.invoice', $order) }}" class="text-sf-accent hover:underline">View invoice {{ $order->invoice_number }}</a>
            </p>
        @endif

        <div class="sf-card mt-6 space-y-3 p-6">
            <h2 class="text-lg font-semibold">Notes</h2>
            @forelse ($order->orderNotes as $note)
                <p class="text-sm border-b border-sf-line pb-2">{{ $note->body }}</p>
            @empty
                <p class="text-sm text-sf-muted">No notes yet.</p>
            @endforelse
            <form method="post" action="{{ route('customer.orders.notes.store', $order) }}" class="space-y-2">
                @csrf
                <textarea aria-label="Order note" name="body" rows="3" class="sf-input" required placeholder="Add a note for this order"></textarea>
                <x-theme::button type="submit">Send note</x-theme::button>
            </form>
        </div>
    </div>
@endsection
