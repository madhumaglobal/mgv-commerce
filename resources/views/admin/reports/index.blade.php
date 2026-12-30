@extends('layouts.admin')
@section('title', 'Reports')
@section('page_title', 'Reports & analytics')
@section('content')
    <x-admin.page-header title="Reports & analytics" description="Transactional sales, customers, products, and payments. Aggregate queries only — no full order table loads." />

    @include('admin.reports.partials.nav', ['section' => 'index', 'period' => $period])
    @include('admin.reports.partials.filters', ['period' => $period, 'export' => 'sales'])

    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-admin.card>
            <p class="text-xs uppercase tracking-wide text-mgv-muted">Gross sales</p>
            <p class="mt-1 text-2xl font-semibold"><x-money :amount="$summary['gross_sales']" /></p>
        </x-admin.card>
        <x-admin.card>
            <p class="text-xs uppercase tracking-wide text-mgv-muted">Refunds</p>
            <p class="mt-1 text-2xl font-semibold"><x-money :amount="$summary['refunds']" /></p>
        </x-admin.card>
        <x-admin.card>
            <p class="text-xs uppercase tracking-wide text-mgv-muted">Net revenue</p>
            <p class="mt-1 text-2xl font-semibold"><x-money :amount="$summary['net_revenue']" /></p>
        </x-admin.card>
        <x-admin.card>
            <p class="text-xs uppercase tracking-wide text-mgv-muted">AOV · Orders</p>
            <p class="mt-1 text-2xl font-semibold"><x-money :amount="$summary['average_order_value']" /></p>
            <p class="text-xs text-mgv-muted">{{ $summary['order_count'] }} orders (excl. cancelled)</p>
        </x-admin.card>
    </div>

    <div class="mb-6 grid gap-4 lg:grid-cols-3">
        <x-admin.card>
            <p class="text-xs uppercase text-mgv-muted">Merchandise</p>
            <p class="mt-1 text-xl font-semibold"><x-money :amount="$summary['gross_merchandise']" /></p>
            <p class="text-xs text-mgv-muted">Discounts <x-money :amount="$summary['discounts']" /></p>
        </x-admin.card>
        <x-admin.card>
            <p class="text-xs uppercase text-mgv-muted">Tax · Shipping</p>
            <p class="mt-1 text-xl font-semibold"><x-money :amount="$summary['tax']" /> · <x-money :amount="$summary['shipping']" /></p>
        </x-admin.card>
        <x-admin.card>
            <p class="text-xs uppercase text-mgv-muted">Cancelled · Refunded orders</p>
            <p class="mt-1 text-xl font-semibold">{{ $summary['cancelled_orders'] }} · {{ $summary['refunded_orders'] }}</p>
        </x-admin.card>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <x-admin.card title="Revenue by period" :padding="false">
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead><tr><th>Bucket</th><th>Orders</th><th>Gross</th><th>Refunds</th><th>Net</th></tr></thead>
                    <tbody class="divide-y divide-mgv-line">
                    @forelse ($revenue as $row)
                        <tr>
                            <td>{{ $row->bucket }}</td>
                            <td>{{ $row->order_count }}</td>
                            <td><x-money :amount="$row->gross_sales" /></td>
                            <td><x-money :amount="$row->refunds" /></td>
                            <td><x-money :amount="$row->net_revenue" /></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-4 text-mgv-muted">No sales in this range.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </x-admin.card>

        <x-admin.card title="Order status" :padding="false">
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead><tr><th>Status</th><th>Count</th><th>Gross</th></tr></thead>
                    <tbody class="divide-y divide-mgv-line">
                    @foreach ($orderStatuses as $row)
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

        <x-admin.card title="Payment methods" :padding="false">
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead><tr><th>Method</th><th>Orders</th><th>Gross</th></tr></thead>
                    <tbody class="divide-y divide-mgv-line">
                    @foreach ($paymentMethods as $row)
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

        <x-admin.card title="Dashboard widgets snapshot">
            <ul class="space-y-2 text-sm">
                <li>New customers: {{ $widgets['customer_summary']['new_customers'] }}</li>
                <li>Customers with orders: {{ $widgets['customer_summary']['customers_with_orders'] }}</li>
                <li>Guest orders: {{ $widgets['customer_summary']['guest_orders'] }}</li>
                <li>Low-stock SKUs: {{ $widgets['low_stock_products']->count() }}</li>
            </ul>
        </x-admin.card>
    </div>
@endsection
