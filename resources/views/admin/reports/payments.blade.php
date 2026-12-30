@extends('layouts.admin')
@section('title', 'Payment & refund report')
@section('page_title', 'Payment & refund report')
@section('content')
    <x-admin.page-header title="Payment & refund report" description="Payment method mix and refund totals from payment records." />
    @include('admin.reports.partials.nav', ['section' => 'payments', 'period' => $period])
    @include('admin.reports.partials.filters', ['period' => $period, 'export' => 'payments'])

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <x-admin.card><p class="text-xs uppercase text-mgv-muted">Gross sales</p><p class="mt-1 text-2xl font-semibold"><x-money :amount="$summary['gross_sales']" /></p></x-admin.card>
        <x-admin.card><p class="text-xs uppercase text-mgv-muted">Refunds</p><p class="mt-1 text-2xl font-semibold"><x-money :amount="$summary['refunds']" /></p></x-admin.card>
        <x-admin.card><p class="text-xs uppercase text-mgv-muted">Net revenue</p><p class="mt-1 text-2xl font-semibold"><x-money :amount="$summary['net_revenue']" /></p></x-admin.card>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <x-admin.card title="Payment methods" :padding="false">
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead><tr><th>Method</th><th>Orders</th><th>Gross</th></tr></thead>
                    <tbody class="divide-y divide-mgv-line">
                    @foreach ($methods as $row)
                        <tr>
                            <td>{{ $row->payment_method }}</td>
                            <td>{{ $row->order_count }}</td>
                            <td><x-money :amount="$row->gross_sales" /></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </x-admin.card>

        <x-admin.card title="Refunds by period" :padding="false">
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead><tr><th>Period</th><th>Events</th><th>Orders</th><th>Refunds</th></tr></thead>
                    <tbody class="divide-y divide-mgv-line">
                    @forelse ($refunds as $row)
                        <tr>
                            <td>{{ $row->bucket }}</td>
                            <td>{{ $row->refund_events }}</td>
                            <td>{{ $row->order_count }}</td>
                            <td><x-money :amount="$row->refunds" /></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-5 py-4 text-mgv-muted">No refunds in this range.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-mgv-line px-5 py-3">
                <a class="text-sm text-mgv-accent hover:underline" href="{{ route('admin.reports.export', ['report' => 'refunds'] + $period) }}">Export refunds CSV</a>
            </div>
        </x-admin.card>
    </div>
@endsection
