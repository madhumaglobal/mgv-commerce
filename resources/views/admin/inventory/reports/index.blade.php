@extends('layouts.admin')

@section('title', 'Inventory reports')
@section('page_title', 'Inventory reports')

@section('content')
    <x-admin.page-header title="Inventory reports" description="Stock health for {{ $location->name }}.">
        <x-slot:actions>
            <x-admin.button variant="secondary" href="{{ route('admin.inventory.items.index') }}">Stock list</x-admin.button>
            <x-admin.button variant="secondary" href="{{ route('admin.inventory.movements.index') }}">Movements</x-admin.button>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <x-admin.card>
            <p class="text-xs uppercase tracking-wide text-mgv-muted">Tracked SKUs</p>
            <p class="mt-1 text-2xl font-semibold">{{ $summary['tracked_skus'] }}</p>
        </x-admin.card>
        <x-admin.card>
            <p class="text-xs uppercase tracking-wide text-mgv-muted">Available units</p>
            <p class="mt-1 text-2xl font-semibold">{{ \App\Core\Support\Quantity::format($summary['available'], true) }}</p>
        </x-admin.card>
        <x-admin.card>
            <p class="text-xs uppercase tracking-wide text-mgv-muted">Low / out (≤ {{ $threshold }})</p>
            <p class="mt-1 text-2xl font-semibold">{{ $summary['low_stock'] }} / {{ $summary['out_of_stock'] }}</p>
        </x-admin.card>
    </div>

    <x-admin.card title="Low & out-of-stock alerts" :padding="false">
        @if ($alerts->isEmpty())
            <x-admin.empty-state title="No alerts" description="Nothing is at or below the low-stock threshold." />
        @else
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                    <tr>
                        <th>SKU</th>
                        <th>Product</th>
                        <th>Available</th>
                        <th>On hand</th>
                        <th>Reserved</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody class="divide-y divide-mgv-line">
                    @foreach ($alerts as $item)
                        @php($unit = $item->variant?->product?->quantityUnit())
                        <tr>
                            <td class="font-medium">{{ $item->sku ?? '—' }}</td>
                            <td>{{ $item->variant?->product?->name ?? '—' }}</td>
                            <td>{{ \App\Core\Support\Quantity::label($item->availableQuantity(), $unit) }}</td>
                            <td>{{ \App\Core\Support\Quantity::label($item->on_hand, $unit) }}</td>
                            <td>{{ \App\Core\Support\Quantity::label($item->reserved, $unit) }}</td>
                            <td class="text-right">
                                <x-admin.button variant="secondary" href="{{ route('admin.inventory.items.show', $item) }}">Open</x-admin.button>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-mgv-line px-5 py-4">{{ $alerts->links() }}</div>
        @endif
    </x-admin.card>
@endsection
