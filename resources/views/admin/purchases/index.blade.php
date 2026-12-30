@extends('layouts.admin')
@section('title', 'Purchases')
@section('page_title', 'Purchases')
@section('content')
    <x-admin.page-header title="Purchases" description="Stock you have bought. Saving a purchase adds its items to inventory.">
        <x-slot:actions>
            @can('purchases.manage')
                <x-admin.button href="{{ route('admin.purchases.create') }}">New purchase</x-admin.button>
            @endcan
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.card class="mb-4">
        <form method="get" class="grid gap-3 md:grid-cols-3">
            <x-admin.input label="Search" name="q" :value="$filters['q']" placeholder="Number, bill number, supplier" />
            <x-admin.select label="Supplier" name="supplier_id">
                <option value="">All</option>
                @foreach ($suppliers as $supplier)
                    <option value="{{ $supplier->id }}" @selected($filters['supplier_id'] === $supplier->id)>{{ $supplier->name }}</option>
                @endforeach
            </x-admin.select>
            <div class="mb-4 flex items-end"><x-admin.button type="submit">Filter</x-admin.button></div>
        </form>
    </x-admin.card>

    <x-admin.card :padding="false">
        @if ($purchases->isEmpty())
            <x-admin.empty-state title="No purchases" description="Record a purchase to add stock and keep a history of what you paid." />
        @else
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr><th>Number</th><th>Supplier</th><th>Date</th><th>Items</th><th>Total</th><th>Status</th><th></th></tr>
                    </thead>
                    <tbody class="divide-y divide-mgv-line">
                        @foreach ($purchases as $purchase)
                            <tr>
                                <td>
                                    <div class="font-medium">{{ $purchase->number }}</div>
                                    <div class="text-xs text-mgv-muted">{{ $purchase->reference }}</div>
                                </td>
                                <td>{{ $purchase->supplier_name ?? '—' }}</td>
                                <td>{{ $purchase->purchased_on->format($store->dateFormat) }}</td>
                                <td>{{ $purchase->items_count }}</td>
                                <td>{{ $purchase->currency }} <x-money :amount="$purchase->total" /></td>
                                <td><x-admin.badge :tone="$purchase->status === \App\Modules\Purchases\Enums\PurchaseStatus::Received ? 'success' : 'neutral'">{{ $purchase->status->label() }}</x-admin.badge></td>
                                <td class="text-right"><x-admin.button variant="secondary" href="{{ route('admin.purchases.show', $purchase) }}">View</x-admin.button></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-mgv-line px-5 py-4">{{ $purchases->links() }}</div>
        @endif
    </x-admin.card>
@endsection
