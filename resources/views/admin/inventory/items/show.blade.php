@extends('layouts.admin')

@section('title', 'Inventory · '.$item->sku)
@section('page_title', $item->sku ?? 'Inventory item')

@section('content')
    <x-admin.page-header :title="$item->sku ?? 'Inventory item'" :description="$item->variant?->product?->name">
        <x-slot:actions>
            <x-admin.button variant="secondary" href="{{ route('admin.inventory.items.index') }}">Back</x-admin.button>
            <x-admin.button variant="secondary" href="{{ route('admin.inventory.movements.index', ['variant_id' => $item->product_variant_id]) }}">All movements</x-admin.button>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="mb-6 grid gap-4 lg:grid-cols-3">
        <x-admin.card>
            <p class="text-xs uppercase tracking-wide text-mgv-muted">On hand</p>
            <p class="mt-1 text-2xl font-semibold">{{ \App\Core\Support\Quantity::label($item->on_hand, $item->variant?->product?->quantityUnit()) }}</p>
        </x-admin.card>
        <x-admin.card>
            <p class="text-xs uppercase tracking-wide text-mgv-muted">Reserved</p>
            <p class="mt-1 text-2xl font-semibold">{{ \App\Core\Support\Quantity::label($item->reserved, $item->variant?->product?->quantityUnit()) }}</p>
        </x-admin.card>
        <x-admin.card>
            <p class="text-xs uppercase tracking-wide text-mgv-muted">Available</p>
            <p class="mt-1 text-2xl font-semibold">{{ \App\Core\Support\Quantity::label($item->availableQuantity(), $item->variant?->product?->quantityUnit()) }}</p>
            @if ($item->isOutOfStock())
                <x-admin.badge tone="danger" class="mt-2">Out of stock</x-admin.badge>
            @elseif ($item->isLowStock($threshold))
                <x-admin.badge tone="warning" class="mt-2">Low stock</x-admin.badge>
            @endif
        </x-admin.card>
    </div>

    @can('inventory.manage')
        <x-admin.card title="Adjust stock" class="mb-6">
            <form method="post" action="{{ route('admin.inventory.items.adjust', $item) }}" class="space-y-4" data-loading>
                @csrf
                <div>
                    <label class="mb-1 block text-sm font-medium" for="mode">Mode</label>
                    <select id="mode" name="mode" class="admin-input" required>
                        <option value="absolute" @selected(old('mode', 'absolute') === 'absolute')>Set absolute on-hand</option>
                        <option value="delta" @selected(old('mode') === 'delta')>Apply delta (+/−)</option>
                    </select>
                </div>
                <x-admin.input label="{{ $item->variant?->product?->soldByWeight() ? 'Quantity ('.$item->variant->product->quantityUnit().')' : 'Quantity' }}" name="quantity" type="number" step="{{ $item->variant?->product?->soldByWeight() ? '0.001' : '1' }}" :value="old('quantity', $item->on_hand)" required />
                <x-admin.input label="Reason" name="reason" :value="old('reason')" required help="Recorded on the movement with your admin account." />
                <x-admin.button type="submit">Save adjustment</x-admin.button>
            </form>
        </x-admin.card>
    @endcan

    <x-admin.card title="Recent movements" :padding="false">
        @if ($item->movements->isEmpty())
            <x-admin.empty-state title="No movements yet" description="Adjustments and order events appear here." />
        @else
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                    <tr>
                        <th>When</th>
                        <th>Type</th>
                        <th>Qty</th>
                        <th>On hand</th>
                        <th>Reserved</th>
                        <th>Reason</th>
                        <th>Actor</th>
                    </tr>
                    </thead>
                    <tbody class="divide-y divide-mgv-line">
                    @foreach ($item->movements as $movement)
                        <tr>
                            <td>{{ $movement->created_at?->format('Y-m-d H:i') }}</td>
                            <td>{{ $movement->type->label() }}</td>
                            <td>{{ \App\Core\Support\Quantity::label($movement->quantity, $item->variant?->product?->quantityUnit()) }}</td>
                            <td>{{ \App\Core\Support\Quantity::format($movement->on_hand_before, (bool) $item->variant?->product?->soldByWeight()) }} → {{ \App\Core\Support\Quantity::format($movement->on_hand_after, (bool) $item->variant?->product?->soldByWeight()) }}</td>
                            <td>{{ \App\Core\Support\Quantity::format($movement->reserved_before, (bool) $item->variant?->product?->soldByWeight()) }} → {{ \App\Core\Support\Quantity::format($movement->reserved_after, (bool) $item->variant?->product?->soldByWeight()) }}</td>
                            <td>{{ $movement->reason ?? '—' }}</td>
                            <td>{{ $movement->actor_type ?? '—' }}@if($movement->actor_id) · {{ Str::limit($movement->actor_id, 8) }}@endif</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-admin.card>
@endsection
