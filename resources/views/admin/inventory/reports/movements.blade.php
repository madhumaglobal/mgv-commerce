@extends('layouts.admin')

@section('title', 'Stock movements')
@section('page_title', 'Stock movements')

@section('content')
    <x-admin.page-header title="Stock movements" description="Immutable history of adjustments, sales, reservations, and restorations.">
        <x-slot:actions>
            <x-admin.button variant="secondary" href="{{ route('admin.inventory.items.index') }}">Stock list</x-admin.button>
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.card class="mb-6">
        <form method="get" class="flex flex-wrap items-end gap-3">
            <x-admin.input label="Search" name="q" :value="$filters['q']" placeholder="Reason or reference" />
            <div>
                <label class="mb-1 block text-sm font-medium" for="type">Type</label>
                <select id="type" name="type" class="admin-input">
                    <option value="">All</option>
                    @foreach ($types as $type)
                        <option value="{{ $type->value }}" @selected(($filters['type'] ?? '') === $type->value)>{{ $type->label() }}</option>
                    @endforeach
                </select>
            </div>
            @if ($filters['variant_id'] ?? null)
                <input type="hidden" name="variant_id" value="{{ $filters['variant_id'] }}">
            @endif
            <x-admin.button type="submit">Filter</x-admin.button>
        </form>
        <p class="mt-3 text-sm text-mgv-muted">Location: {{ $location->name }}</p>
    </x-admin.card>

    <x-admin.card :padding="false">
        @if ($movements->isEmpty())
            <x-admin.empty-state title="No movements" description="Movements appear when stock is adjusted or orders change inventory." />
        @else
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                    <tr>
                        <th>When</th>
                        <th>Type</th>
                        <th>SKU</th>
                        <th>Qty</th>
                        <th>On hand</th>
                        <th>Reason</th>
                        <th>Reference</th>
                    </tr>
                    </thead>
                    <tbody class="divide-y divide-mgv-line">
                    @foreach ($movements as $movement)
                        @php($weight = (bool) $movement->item?->variant?->product?->soldByWeight())
                        @php($unit = $movement->item?->variant?->product?->quantityUnit())
                        <tr>
                            <td>{{ $movement->created_at?->format('Y-m-d H:i') }}</td>
                            <td>{{ $movement->type->label() }}</td>
                            <td>{{ $movement->item?->sku ?? '—' }}</td>
                            <td>{{ \App\Core\Support\Quantity::label($movement->quantity, $unit) }}</td>
                            <td>{{ \App\Core\Support\Quantity::format($movement->on_hand_before, $weight) }} → {{ \App\Core\Support\Quantity::format($movement->on_hand_after, $weight) }}</td>
                            <td>{{ $movement->reason ?? '—' }}</td>
                            <td>
                                @if ($movement->reference_type)
                                    {{ $movement->reference_type }} · {{ Str::limit((string) $movement->reference_id, 10) }}
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-mgv-line px-5 py-4">{{ $movements->links() }}</div>
        @endif
    </x-admin.card>
@endsection
