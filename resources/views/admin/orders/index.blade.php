@extends('layouts.admin')
@section('title', 'Orders')
@section('page_title', 'Orders')
@section('content')
    <x-admin.page-header title="Orders" description="List, filter, and manage store orders with frozen pricing snapshots.">
        <x-slot:actions>
            @can('orders.manage')
                <x-admin.button href="{{ route('admin.orders.create') }}">Create order</x-admin.button>
            @endcan
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.card class="mb-4">
        <form method="get" class="grid gap-3 md:grid-cols-4">
            <x-admin.input label="Search" name="q" :value="$filters['q'] ?? ''" placeholder="Number, email, name" />
            <x-admin.select label="Order status" name="status">
                <option value="">All</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </x-admin.select>
            <x-admin.select label="Payment status" name="payment_status">
                <option value="">All</option>
                @foreach (\App\Modules\Payments\Enums\PaymentStatus::cases() as $status)
                    @if ($status !== \App\Modules\Payments\Enums\PaymentStatus::Cancelled)
                        <option value="{{ $status->value }}" @selected(($filters['payment_status'] ?? '') === $status->value)>{{ $status->label() }}</option>
                    @endif
                @endforeach
            </x-admin.select>
            <div class="flex items-end"><x-admin.button type="submit">Filter</x-admin.button></div>
        </form>
    </x-admin.card>

    <x-admin.card :padding="false">
        @if ($orders->isEmpty())
            <x-admin.empty-state title="No orders" description="Orders appear after checkout or manual creation." />
        @else
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Number</th>
                            <th>Customer</th>
                            <th>Status</th>
                            <th>Payment</th>
                            <th>Total</th>
                            <th>Placed</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-mgv-line">
                        @foreach ($orders as $order)
                            <tr>
                                <td class="font-medium">{{ $order->number }}</td>
                                <td>
                                    <div>{{ $order->customer_name }}</div>
                                    <div class="text-xs text-mgv-muted">{{ $order->email }}</div>
                                </td>
                                <td>{{ $order->status->label() }}</td>
                                <td>{{ $order->payment_status->label() }}</td>
                                <td>{{ $order->currency }} <x-money :amount="$order->grand_total" /></td>
                                <td>{{ $order->placed_at?->toDayDateTimeString() ?? '—' }}</td>
                                <td>
                                    <x-admin.button variant="secondary" href="{{ route('admin.orders.show', $order) }}">View</x-admin.button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-mgv-line px-5 py-4">{{ $orders->links() }}</div>
        @endif
    </x-admin.card>
@endsection
