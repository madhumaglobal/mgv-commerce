@extends('theme::layouts.account')

@section('account')
    <h1 class="sf-page-title">Hello, {{ $customer->name }}</h1>
    <p class="mt-2 text-sf-muted">Here is an overview of your account.</p>

    <div class="mt-8 grid gap-4 sm:grid-cols-3">
        <a href="{{ route('customer.orders.index') }}" class="sf-card flex flex-col gap-2 p-5 transition hover:border-sf-accent">
            <span class="flex items-center gap-2 text-sm font-medium text-sf-muted">@include('theme::partials.icon', ['icon' => 'box', 'size' => 'size-4'])Orders</span>
            <span class="text-3xl font-semibold">{{ $orderCount }}</span>
            <span class="mt-auto text-sm font-medium text-sf-accent">View order history</span>
        </a>
        @foreach (['Default billing' => $defaultBilling, 'Default shipping' => $defaultShipping] as $label => $address)
            <a href="{{ route('customer.addresses.index') }}" class="sf-card flex flex-col gap-2 p-5 transition hover:border-sf-accent">
                <span class="flex items-center gap-2 text-sm font-medium text-sf-muted">@include('theme::partials.icon', ['icon' => 'pin', 'size' => 'size-4']){{ $label }}</span>
                <span class="text-sm">{{ $address?->singleLine() ?? 'Not set' }}</span>
                <span class="mt-auto pt-1 text-sm font-medium text-sf-accent">Manage addresses</span>
            </a>
        @endforeach
    </div>

    <section class="mt-10">
        <div class="mb-4 flex items-center justify-between gap-3">
            <h2 class="text-lg font-semibold">Recent orders</h2>
            <a href="{{ route('customer.orders.index') }}" class="sf-link text-sm">All orders</a>
        </div>

        @if ($recentOrders->isEmpty())
            <x-theme::empty-state title="No orders yet" description="You have not placed any orders yet.">
                <x-theme::button href="{{ route('storefront.products.index') }}">Start shopping</x-theme::button>
            </x-theme::empty-state>
        @else
            <ul class="sf-card divide-y divide-sf-line">
                @foreach ($recentOrders as $order)
                    <li>
                        <a href="{{ route('customer.orders.show', $order) }}" class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 text-sm transition hover:bg-sf-subtle">
                            <span>
                                <span class="block font-semibold">{{ $order->number }}</span>
                                <span class="text-sf-muted">{{ $order->placed_at?->toFormattedDateString() }}</span>
                            </span>
                            <span class="flex items-center gap-4">
                                <span class="sf-status">{{ $order->status->label() }}</span>
                                <span class="font-semibold">{{ $currencySymbol }}{{ \App\Core\Support\Money::format($order->grand_total) }}</span>
                                @include('theme::partials.icon', ['icon' => 'right', 'size' => 'size-4 text-sf-muted'])
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
@endsection
