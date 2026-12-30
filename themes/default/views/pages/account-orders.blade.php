@extends('theme::layouts.account')

@section('account')
    <div>
        <h1 class="sf-page-title">My orders</h1>

        @if ($orders->isEmpty())
            <div class="mt-8"><x-theme::empty-state title="No orders yet" description="You have not placed any orders yet."><x-theme::button href="{{ route('storefront.products.index') }}">Start shopping</x-theme::button></x-theme::empty-state></div>
        @else
            <div class="sf-card mt-8 overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="border-b border-sf-line bg-sf-subtle text-left text-sf-muted">
                            <th class="px-4 py-3 font-medium" scope="col">Order</th>
                            <th class="px-4 py-3 font-medium" scope="col">Placed</th>
                            <th class="px-4 py-3 font-medium" scope="col">Status</th>
                            <th class="px-4 py-3 font-medium" scope="col">Payment</th>
                            <th class="px-4 py-3 font-medium" scope="col">Total</th>
                            <th class="px-4 py-3 font-medium" scope="col"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($orders as $order)
                            <tr class="border-b border-sf-line last:border-0">
                                <td class="px-4 py-3 font-medium">{{ $order->number }}</td>
                                <td class="px-4 py-3">{{ $order->placed_at?->toFormattedDateString() }}</td>
                                <td class="px-4 py-3"><span class="sf-status">{{ $order->status->label() }}</span></td>
                                <td class="px-4 py-3">{{ $order->payment_status->label() }}</td>
                                <td class="px-4 py-3">{{ $currencySymbol }}{{ \App\Core\Support\Money::format($order->grand_total) }}</td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('customer.orders.show', $order) }}" class="text-sf-accent hover:underline">View</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $orders->links('theme::partials.pagination') }}</div>
        @endif
    </div>
@endsection
