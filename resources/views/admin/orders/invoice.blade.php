<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $order->invoice_number }}</title>
    <style>
        body { font-family: ui-sans-serif, system-ui, sans-serif; color: #111; margin: 2rem; }
        h1 { margin: 0 0 .25rem; }
        table { width: 100%; border-collapse: collapse; margin-top: 1.5rem; }
        th, td { border-bottom: 1px solid #ddd; padding: .5rem; text-align: left; }
        .meta { color: #555; font-size: .9rem; }
        .totals { margin-top: 1rem; width: 280px; margin-left: auto; }
        .totals div { display: flex; justify-content: space-between; margin: .25rem 0; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <p class="no-print"><a href="{{ route('admin.orders.show', $order) }}">← Back to order</a> · <button onclick="window.print()">Print</button></p>
    <h1>Invoice {{ $order->invoice_number }}</h1>
    <p class="meta">Order {{ $order->number }} · Issued {{ $order->invoiced_at?->toDayDateTimeString() }}</p>
    <p>
        <strong>Bill to</strong><br>
        {{ $order->customer_name }}<br>
        {{ $order->email }}<br>
        {{ $order->billing_address['line1'] ?? '' }}<br>
        {{ $order->billing_address['city'] ?? '' }} {{ $order->billing_address['postal_code'] ?? '' }}
    </p>
    <table>
        <thead><tr><th>Item</th><th>Qty</th><th>Unit</th><th>Total</th></tr></thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td>{{ $item->name }}</td>
                    <td>{{ $item->formattedQuantity() }}</td>
                    <td><x-money :amount="$item->unit_price" /></td>
                    <td><x-money :amount="$item->line_total" /></td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <div class="totals">
        <div><span>Subtotal</span><span><x-money :amount="$order->subtotal" /></span></div>
        <div><span>Discount</span><span><x-money :amount="$order->discount_total" /></span></div>
        <div><span>Tax</span><span><x-money :amount="$order->snapshottedTaxTotal()" /></span></div>
        <div><span>Shipping</span><span><x-money :amount="$order->shipping_total" /></span></div>
        <div><strong>Total</strong><strong>{{ $order->currency }} <x-money :amount="$order->grand_total" /></strong></div>
    </div>
</body>
</html>
