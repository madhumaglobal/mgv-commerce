@php
    $isReceived = $purchase->status === \App\Modules\Purchases\Enums\PurchaseStatus::Received;
@endphp
@extends('layouts.admin')
@section('title', $purchase->number)
@section('page_title', 'Purchase')
@section('content')
    <x-admin.page-header title="{{ $purchase->number }}">
        <x-slot:actions>
            <x-admin.button variant="secondary" href="{{ route('admin.purchases.index') }}">Back</x-admin.button>
            @if ($isReceived)
                @can('purchases.manage')
                    <form method="post" action="{{ route('admin.purchases.cancel', $purchase) }}" onsubmit="return confirm('Cancel this purchase and remove its items from stock?')">
                        @csrf
                        <x-admin.button variant="danger" type="submit">Cancel purchase</x-admin.button>
                    </form>
                @endcan
            @endif
        </x-slot:actions>
    </x-admin.page-header>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
        <x-admin.card title="Items" :padding="false">
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead><tr><th>Item</th><th>Quantity</th><th>Unit cost</th><th>Total</th></tr></thead>
                    <tbody class="divide-y divide-mgv-line">
                        @foreach ($purchase->items as $item)
                            <tr>
                                <td>
                                    <div class="font-medium">{{ $item->name }}</div>
                                    <div class="text-xs text-mgv-muted">{{ $item->sku }}</div>
                                </td>
                                <td>{{ \App\Core\Support\Quantity::label($item->quantity, $item->variant?->quantityUnit()) }}</td>
                                <td><x-money :amount="$item->unit_cost" /></td>
                                <td><x-money :amount="$item->line_total" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-admin.card>

        <x-admin.card title="Details" class="h-fit">
            <dl class="space-y-2 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-mgv-muted">Status</dt><dd><x-admin.badge :tone="$isReceived ? 'success' : 'neutral'">{{ $purchase->status->label() }}</x-admin.badge></dd></div>
                <div class="flex justify-between gap-4"><dt class="text-mgv-muted">Supplier</dt><dd>{{ $purchase->supplier_name ?? '—' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-mgv-muted">Date</dt><dd>{{ $purchase->purchased_on->format($store->dateFormat) }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-mgv-muted">Bill number</dt><dd>{{ $purchase->reference ?? '—' }}</dd></div>
                <div class="flex justify-between gap-4 border-t border-mgv-line pt-2 text-base font-semibold"><dt>Total</dt><dd>{{ $purchase->currency }} <x-money :amount="$purchase->total" /></dd></div>
            </dl>
            @if ($purchase->notes)
                <p class="mt-4 text-sm text-mgv-muted">{{ $purchase->notes }}</p>
            @endif
        </x-admin.card>
    </div>
@endsection
