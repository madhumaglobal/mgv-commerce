@extends('layouts.admin')
@section('title', 'Sales report')
@section('page_title', 'Sales report')
@section('content')
    <x-admin.page-header title="Sales report" description="Gross merchandise, discounts, refunds, and net revenue." />
    @include('admin.reports.partials.nav', ['section' => 'sales', 'period' => $period])
    @include('admin.reports.partials.filters', ['period' => $period, 'export' => 'revenue'])

    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-admin.card><p class="text-xs uppercase text-mgv-muted">Gross merchandise</p><p class="mt-1 text-2xl font-semibold"><x-money :amount="$summary['gross_merchandise']" /></p></x-admin.card>
        <x-admin.card><p class="text-xs uppercase text-mgv-muted">Discounts</p><p class="mt-1 text-2xl font-semibold"><x-money :amount="$summary['discounts']" /></p></x-admin.card>
        <x-admin.card><p class="text-xs uppercase text-mgv-muted">Gross sales</p><p class="mt-1 text-2xl font-semibold"><x-money :amount="$summary['gross_sales']" /></p></x-admin.card>
        <x-admin.card><p class="text-xs uppercase text-mgv-muted">Net revenue</p><p class="mt-1 text-2xl font-semibold"><x-money :amount="$summary['net_revenue']" /></p></x-admin.card>
    </div>

    <x-admin.card title="Revenue by {{ $period['granularity'] }}" :padding="false">
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead><tr><th>Period</th><th>Orders</th><th>Gross</th><th>Discounts</th><th>Refunds</th><th>Net</th></tr></thead>
                <tbody class="divide-y divide-mgv-line">
                @foreach ($revenue as $row)
                    <tr>
                        <td>{{ $row->bucket }}</td>
                        <td>{{ $row->order_count }}</td>
                        <td><x-money :amount="$row->gross_sales" /></td>
                        <td><x-money :amount="$row->discounts" /></td>
                        <td><x-money :amount="$row->refunds" /></td>
                        <td><x-money :amount="$row->net_revenue" /></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </x-admin.card>
@endsection
