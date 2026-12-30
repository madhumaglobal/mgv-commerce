@extends('layouts.admin')
@section('title', 'Shipments')
@section('page_title', 'Shipments')
@section('content')
    <x-admin.page-header title="Shipments" description="Manual fulfillment packages. Order status stays separate from shipment delivery status.">
        <x-slot:actions>
            <x-admin.button variant="secondary" href="{{ route('admin.shipping.zones.index') }}">Zones</x-admin.button>
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.card class="mb-6">
        <form method="get" class="flex flex-wrap items-end gap-3">
            <x-admin.input label="Search" name="q" :value="$filters['q']" placeholder="Order, tracking, provider" />
            <div>
                <label class="mb-1 block text-sm font-medium" for="status">Status</label>
                <select id="status" name="status" class="admin-input">
                    <option value="">All</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>
            <x-admin.button type="submit">Filter</x-admin.button>
        </form>
    </x-admin.card>

    <x-admin.card :padding="false">
        @if ($shipments->isEmpty())
            <x-admin.empty-state title="No shipments" description="Create shipments from an order detail page." />
        @else
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                    <tr>
                        <th>Order</th>
                        <th>#</th>
                        <th>Provider</th>
                        <th>Method</th>
                        <th>Tracking</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody class="divide-y divide-mgv-line">
                    @foreach ($shipments as $shipment)
                        <tr>
                            <td>
                                @if ($shipment->order)
                                    <a class="text-mgv-accent hover:underline" href="{{ route('admin.orders.show', $shipment->order) }}">{{ $shipment->order->number }}</a>
                                @else
                                    —
                                @endif
                            </td>
                            <td>{{ $shipment->sequence }}</td>
                            <td>{{ $shipment->provider_name ?: '—' }}</td>
                            <td>{{ $shipment->method_name ?: '—' }}</td>
                            <td>{{ $shipment->tracking_number ?: '—' }}</td>
                            <td>{{ $shipment->status->label() }}</td>
                            <td>{{ $shipment->shipment_date?->toDateString() ?? '—' }}</td>
                            <td class="text-right">
                                <x-admin.button variant="secondary" href="{{ route('admin.shipping.shipments.show', $shipment) }}">Open</x-admin.button>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-mgv-line px-5 py-4">{{ $shipments->links() }}</div>
        @endif
    </x-admin.card>
@endsection
