@extends('layouts.admin')
@section('title', 'Product performance')
@section('page_title', 'Product performance')
@section('content')
    <x-admin.page-header title="Product performance" description="Best sellers by units and line revenue. Cancelled orders excluded." />
    @include('admin.reports.partials.nav', ['section' => 'products', 'period' => $period])
    @include('admin.reports.partials.filters', ['period' => $period, 'export' => 'products'])

    <div class="grid gap-6 lg:grid-cols-2">
        <x-admin.card title="Best-selling products" :padding="false">
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead><tr><th>Product</th><th>Units</th><th>Gross</th><th>Orders</th></tr></thead>
                    <tbody class="divide-y divide-mgv-line">
                    @forelse ($products as $row)
                        <tr>
                            <td>
                                <div class="font-medium">{{ $row->name }}</div>
                                <div class="text-xs text-mgv-muted">{{ $row->sku }}</div>
                            </td>
                            <td>{{ $row->units_sold }}</td>
                            <td><x-money :amount="$row->gross_revenue" /></td>
                            <td>{{ $row->order_count }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-5 py-4 text-mgv-muted">No product sales in range.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-mgv-line px-5 py-3">
                <a class="text-sm text-mgv-accent hover:underline" href="{{ route('admin.reports.export', ['report' => 'products'] + $period) }}">Export product CSV</a>
            </div>
        </x-admin.card>

        <x-admin.card title="Low-stock products" :padding="false">
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead><tr><th>SKU</th><th>Available</th><th>On hand</th><th>Reserved</th></tr></thead>
                    <tbody class="divide-y divide-mgv-line">
                    @forelse ($lowStock as $row)
                        <tr>
                            <td>
                                <div class="font-medium">{{ $row->sku }}</div>
                                <div class="text-xs text-mgv-muted">{{ $row->name }}</div>
                            </td>
                            <td>{{ $row->available }}</td>
                            <td>{{ $row->on_hand }}</td>
                            <td>{{ $row->reserved }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-5 py-4 text-mgv-muted">No low-stock alerts.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-mgv-line px-5 py-3">
                <a class="text-sm text-mgv-accent hover:underline" href="{{ route('admin.reports.export', ['report' => 'low-stock'] + $period) }}">Export low-stock CSV</a>
            </div>
        </x-admin.card>
    </div>
@endsection
