@extends('layouts.admin')
@section('title', 'Order report')
@section('page_title', 'Order report')
@section('content')
    <x-admin.page-header title="Order report" description="Order volume, average order value, and status breakdown." />
    @include('admin.reports.partials.nav', ['section' => 'orders', 'period' => $period])
    @include('admin.reports.partials.filters', ['period' => $period, 'export' => 'orders'])

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <x-admin.card><p class="text-xs uppercase text-mgv-muted">Orders (excl. cancelled)</p><p class="mt-1 text-2xl font-semibold">{{ $summary['order_count'] }}</p></x-admin.card>
        <x-admin.card><p class="text-xs uppercase text-mgv-muted">Average order value</p><p class="mt-1 text-2xl font-semibold"><x-money :amount="$summary['average_order_value']" /></p></x-admin.card>
        <x-admin.card><p class="text-xs uppercase text-mgv-muted">Cancelled</p><p class="mt-1 text-2xl font-semibold">{{ $summary['cancelled_orders'] }}</p></x-admin.card>
    </div>

    <x-admin.card title="Orders by status" :padding="false">
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead><tr><th>Status</th><th>Count</th><th>Gross sales</th></tr></thead>
                <tbody class="divide-y divide-mgv-line">
                @foreach ($statuses as $row)
                    <tr>
                        <td>{{ $row->label }}</td>
                        <td>{{ $row->total }}</td>
                        <td><x-money :amount="$row->gross_sales" /></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </x-admin.card>
@endsection
