@extends('layouts.admin')

@section('title', 'Dashboard')
@section('page_title', 'Dashboard')

@section('content')
    <x-admin.page-header
        title="Dashboard"
        description="Live store metrics from your database. Commerce widgets stay empty until those modules record data."
    />

    <div class="mb-4 rounded-xl border border-dashed border-mgv-line bg-white px-4 py-3 text-sm text-mgv-muted">
        Showing real values only.
        Customers module: {{ $metrics['availability']['customers'] ? 'available' : 'unavailable' }}.
        Orders: {{ $metrics['availability']['orders'] ? 'available' : 'not installed yet' }}.
        Products: {{ $metrics['availability']['products'] ? 'available' : 'not installed yet' }}.
        Generated {{ $metrics['generated_at']->toDayDateTimeString() }}.
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <x-admin.stat-card
            label="Total sales"
            :value="$metrics['currency_symbol'].number_format($metrics['total_sales'], 2)"
            :available="$metrics['availability']['orders']"
            hint="Sum of order totals"
        />
        <x-admin.stat-card
            label="Total orders"
            :value="number_format($metrics['total_orders'])"
            :available="$metrics['availability']['orders']"
        />
        <x-admin.stat-card
            label="Pending orders"
            :value="number_format($metrics['pending_orders'])"
            :available="$metrics['availability']['orders']"
        />
        <x-admin.stat-card
            label="Total customers"
            :value="number_format($metrics['total_customers'])"
            :available="$metrics['availability']['customers']"
            hint="Registered customer accounts"
        />
        <x-admin.stat-card
            label="Average order value"
            :value="$metrics['currency_symbol'].number_format($metrics['average_order_value'], 2)"
            :available="$metrics['availability']['orders']"
        />
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        <x-admin.card class="xl:col-span-2" title="Sales (last 14 days)" description="Daily totals from the orders table when present.">
            <div class="h-64" data-sales-chart
                 data-labels='@json($metrics['sales_chart']['labels'])'
                 data-values='@json($metrics['sales_chart']['values'])'>
                <canvas id="mgv-sales-chart" height="220"></canvas>
            </div>
            @unless ($metrics['availability']['orders'])
                <p class="mt-3 text-sm text-mgv-muted">Chart values are zero until the Orders module creates sales data.</p>
            @endunless
        </x-admin.card>

        <x-admin.card title="Order status summary" description="Counts grouped by status." :padding="false">
            @if ($metrics['order_status_summary']->isEmpty())
                <x-admin.empty-state
                    title="No order statuses"
                    description="Status breakdown appears after orders exist in the database."
                />
            @else
                <div class="admin-table-wrap">
                    <table class="admin-table">
                        <thead>
                        <tr>
                            <th>Status</th>
                            <th>Orders</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach ($metrics['order_status_summary'] as $row)
                            <tr>
                                <td><x-admin.badge>{{ $row->label ?? $row->status }}</x-admin.badge></td>
                                <td>{{ number_format($row->total) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-admin.card>
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        <x-admin.card title="Recent orders" :padding="false">
            @if ($metrics['recent_orders']->isEmpty())
                <x-admin.empty-state
                    title="No recent orders"
                    description="Recent orders will list here from the orders table."
                />
            @else
                <div class="admin-table-wrap">
                    <table class="admin-table">
                        <thead>
                        <tr>
                            <th>Order</th>
                            <th>Status</th>
                            <th>Created</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach ($metrics['recent_orders'] as $order)
                            <tr>
                                <td>#{{ $order->id }}</td>
                                <td>{{ $order->status ?? '—' }}</td>
                                <td>{{ \Illuminate\Support\Carbon::parse($order->created_at)->diffForHumans() }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-admin.card>

        <x-admin.card title="Best-selling products" :padding="false">
            @if ($metrics['best_selling_products']->isEmpty())
                <x-admin.empty-state
                    title="No product sales yet"
                    description="Rankings use order line quantities when catalog and orders data exist."
                />
            @else
                <div class="admin-table-wrap">
                    <table class="admin-table">
                        <thead>
                        <tr>
                            <th>Product</th>
                            <th>Units</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach ($metrics['best_selling_products'] as $product)
                            <tr>
                                <td>{{ $product->name }}</td>
                                <td>{{ number_format($product->units_sold) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-admin.card>

        <x-admin.card title="Low-stock products" :padding="false">
            @if ($metrics['low_stock_products']->isEmpty())
                <x-admin.empty-state
                    title="No low-stock items"
                    description="Inventory thresholds will surface products when inventory data is available."
                />
            @else
                <div class="admin-table-wrap">
                    <table class="admin-table">
                        <thead>
                        <tr>
                            <th>Item</th>
                            <th>Qty</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach ($metrics['low_stock_products'] as $item)
                            <tr>
                                <td>{{ $item->name ?? ('Item #'.($item->id ?? $item->product_id ?? '—')) }}</td>
                                <td>{{ \App\Core\Support\Quantity::label($item->quantity ?? $item->stock_quantity ?? null, $item->weight_unit ?? null) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-admin.card>
    </div>
@endsection

@push('scripts')
@endpush
