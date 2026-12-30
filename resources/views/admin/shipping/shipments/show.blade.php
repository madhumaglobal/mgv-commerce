@extends('layouts.admin')
@section('title', 'Shipment #'.$shipment->sequence)
@section('page_title', 'Shipment #'.$shipment->sequence)
@section('content')
    <x-admin.page-header :title="'Shipment #'.$shipment->sequence" :description="'Order '.($shipment->order?->number ?? '—').' · '.$shipment->status->label()">
        <x-slot:actions>
            @if ($shipment->order)
                <x-admin.button variant="secondary" href="{{ route('admin.orders.show', $shipment->order) }}">Order</x-admin.button>
            @endif
            <x-admin.button variant="secondary" href="{{ route('admin.shipping.shipments.index') }}">All shipments</x-admin.button>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="grid gap-4 lg:grid-cols-3">
        <div class="space-y-4 lg:col-span-2">
            <x-admin.card title="Package contents">
                @if ($shipment->items->isEmpty())
                    <p class="text-sm text-mgv-muted">No line items on this shipment (checkout placeholder).</p>
                @else
                    <table class="admin-table">
                        <thead><tr><th>Item</th><th>SKU</th><th>Qty</th></tr></thead>
                        <tbody>
                        @foreach ($shipment->items as $item)
                            <tr>
                                <td>{{ $item->orderItem?->name ?? 'Item' }}</td>
                                <td>{{ $item->orderItem?->sku ?? '—' }}</td>
                                <td>{{ \App\Core\Support\Quantity::label($item->quantity, $item->orderItem?->quantityUnit()) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                @endif
            </x-admin.card>

            @can('shipping.manage')
                <x-admin.card title="Update shipment">
                    <form method="post" action="{{ route('admin.shipping.shipments.update', $shipment) }}" class="space-y-3" data-loading>
                        @csrf @method('PUT')
                        <div class="grid gap-3 md:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-sm font-medium" for="provider_key">Provider</label>
                                <select id="provider_key" name="provider_key" class="admin-input">
                                    @foreach ($providers as $provider)
                                        <option value="{{ $provider->key() }}" @selected(old('provider_key', $shipment->provider_key) === $provider->key())>{{ $provider->name() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <x-admin.input label="Provider name" name="provider_name" :value="old('provider_name', $shipment->provider_name)" />
                            <div>
                                <label class="mb-1 block text-sm font-medium" for="shipping_method_id">Shipping method</label>
                                <select id="shipping_method_id" name="shipping_method_id" class="admin-input">
                                    <option value="">Custom / none</option>
                                    @foreach ($methods as $method)
                                        <option value="{{ $method->id }}" @selected(old('shipping_method_id', $shipment->shipping_method_id) === $method->id)>{{ $method->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <x-admin.input label="Method name" name="method_name" :value="old('method_name', $shipment->method_name)" />
                            <x-admin.input label="Tracking number" name="tracking_number" :value="old('tracking_number', $shipment->tracking_number)" />
                            <x-admin.input label="Tracking URL" name="tracking_url" type="url" :value="old('tracking_url', $shipment->tracking_url)" />
                            <x-admin.input label="Shipment date" name="shipment_date" type="date" :value="old('shipment_date', optional($shipment->shipment_date)->toDateString())" />
                            <div>
                                <label class="mb-1 block text-sm font-medium" for="status">Delivery status</label>
                                <select id="status" name="status" class="admin-input" required>
                                    @foreach ($statuses as $status)
                                        <option value="{{ $status->value }}" @selected(old('status', $shipment->status->value) === $status->value)>{{ $status->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium" for="notes">Notes</label>
                            <textarea id="notes" name="notes" rows="3" class="admin-input">{{ old('notes', $shipment->notes) }}</textarea>
                        </div>
                        <x-admin.input label="History note" name="history_note" :value="old('history_note')" />
                        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="notify_customer" value="1" @checked(old('notify_customer'))> Email customer about this update</label>
                        <x-admin.button type="submit">Save shipment</x-admin.button>
                    </form>
                </x-admin.card>
            @endcan
        </div>

        <div class="space-y-4">
            <x-admin.card title="Summary">
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between"><dt>Status</dt><dd>{{ $shipment->status->label() }}</dd></div>
                    <div class="flex justify-between"><dt>Provider</dt><dd>{{ $shipment->provider_name ?: '—' }}</dd></div>
                    <div class="flex justify-between"><dt>Shipped</dt><dd>{{ $shipment->shipped_at?->toDateTimeString() ?? '—' }}</dd></div>
                    <div class="flex justify-between"><dt>Delivered</dt><dd>{{ $shipment->delivered_at?->toDateTimeString() ?? '—' }}</dd></div>
                    @if ($shipment->resolvedTrackingUrl())
                        <div><a class="text-mgv-accent hover:underline" href="{{ $shipment->resolvedTrackingUrl() }}" target="_blank" rel="noopener">Open tracking URL</a></div>
                    @endif
                </dl>
            </x-admin.card>

            <x-admin.card title="Shipment history">
                <ul class="space-y-2 text-sm">
                    @forelse ($shipment->statusHistories as $history)
                        <li>
                            <div class="font-medium">{{ $history->from_status?->label() ?? '—' }} → {{ $history->to_status->label() }}</div>
                            <div class="text-xs text-mgv-muted">{{ $history->created_at?->toDateTimeString() }} · {{ $history->actor_type }} · {{ $history->note }}</div>
                        </li>
                    @empty
                        <li class="text-mgv-muted">No history yet.</li>
                    @endforelse
                </ul>
            </x-admin.card>
        </div>
    </div>
@endsection
