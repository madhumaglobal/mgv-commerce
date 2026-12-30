@extends('layouts.admin')

@section('title', 'Inventory')
@section('page_title', 'Inventory')

@section('content')
    <x-admin.page-header title="Inventory" description="Variant-level stock at the default warehouse. Available = on hand − reserved.">
        <x-slot:actions>
            <x-admin.button variant="secondary" href="{{ route('admin.inventory.reports.index') }}">Reports</x-admin.button>
            <x-admin.button variant="secondary" href="{{ route('admin.inventory.movements.index') }}">Movements</x-admin.button>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-admin.card>
            <p class="text-xs uppercase tracking-wide text-mgv-muted">On hand</p>
            <p class="mt-1 text-2xl font-semibold">{{ \App\Core\Support\Quantity::format($summary['on_hand'], true) }}</p>
        </x-admin.card>
        <x-admin.card>
            <p class="text-xs uppercase tracking-wide text-mgv-muted">Reserved</p>
            <p class="mt-1 text-2xl font-semibold">{{ \App\Core\Support\Quantity::format($summary['reserved'], true) }}</p>
        </x-admin.card>
        <x-admin.card>
            <p class="text-xs uppercase tracking-wide text-mgv-muted">Available</p>
            <p class="mt-1 text-2xl font-semibold">{{ \App\Core\Support\Quantity::format($summary['available'], true) }}</p>
        </x-admin.card>
        <x-admin.card>
            <p class="text-xs uppercase tracking-wide text-mgv-muted">Low / out</p>
            <p class="mt-1 text-2xl font-semibold">{{ $summary['low_stock'] }} / {{ $summary['out_of_stock'] }}</p>
        </x-admin.card>
    </div>

    <x-admin.card class="mb-6">
        <form method="get" class="flex flex-wrap items-end gap-3">
            <x-admin.input label="Search" name="q" :value="$filters['q']" placeholder="SKU or product" />
            <div>
                <label class="mb-1 block text-sm font-medium" for="status">Status</label>
                <select id="status" name="status" class="admin-input">
                    <option value="">All</option>
                    <option value="in_stock" @selected(($filters['status'] ?? '') === 'in_stock')>In stock</option>
                    <option value="low" @selected(($filters['status'] ?? '') === 'low')>Low stock</option>
                    <option value="out" @selected(($filters['status'] ?? '') === 'out')>Out of stock</option>
                </select>
            </div>
            <x-admin.button type="submit">Filter</x-admin.button>
        </form>
        <p class="mt-3 text-sm text-mgv-muted">Location: {{ $location->name }} ({{ $location->code }}) · Low-stock threshold: {{ $threshold }}</p>
    </x-admin.card>

    <x-admin.card :padding="false">
        @if ($items->isEmpty())
            <x-admin.empty-state title="No inventory rows" description="Stock rows are created when you adjust stock or when orders reserve/reduce inventory for a variant." />
        @else
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                    <tr>
                        <th>SKU</th>
                        <th>Product</th>
                        <th>On hand</th>
                        <th>Reserved</th>
                        <th>Available</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody class="divide-y divide-mgv-line">
                    @foreach ($items as $item)
                        @php
                            $available = $item->availableQuantity();
                            $weight = (bool) $item->variant?->product?->soldByWeight();
                            $unit = $item->variant?->product?->quantityUnit();
                            $tone = ! \App\Core\Support\Quantity::isPositive($available) ? 'danger' : (! \App\Core\Support\Quantity::isLessThan((string) $threshold, $available) ? 'warning' : 'success');
                            $label = ! \App\Core\Support\Quantity::isPositive($available) ? 'Out of stock' : (! \App\Core\Support\Quantity::isLessThan((string) $threshold, $available) ? 'Low stock' : 'In stock');
                        @endphp
                        <tr>
                            <td class="font-medium">{{ $item->sku ?? '—' }}</td>
                            <td>{{ $item->variant?->product?->name ?? '—' }}</td>
                            <td>{{ \App\Core\Support\Quantity::label($item->on_hand, $unit) }}</td>
                            <td>{{ \App\Core\Support\Quantity::label($item->reserved, $unit) }}</td>
                            <td>{{ \App\Core\Support\Quantity::label($available, $unit) }}</td>
                            <td><x-admin.badge :tone="$tone">{{ $label }}</x-admin.badge></td>
                            <td class="text-right">
                                <x-admin.button variant="secondary" href="{{ route('admin.inventory.items.show', $item) }}">View</x-admin.button>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-mgv-line px-5 py-4">{{ $items->links() }}</div>
        @endif
    </x-admin.card>
@endsection
