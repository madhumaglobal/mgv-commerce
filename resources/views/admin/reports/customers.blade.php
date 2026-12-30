@extends('layouts.admin')
@section('title', 'Customer report')
@section('page_title', 'Customer report')
@section('content')
    <x-admin.page-header title="Customer report" description="New registrations and purchase summaries from transactional orders." />
    @include('admin.reports.partials.nav', ['section' => 'customers', 'period' => $period])
    @include('admin.reports.partials.filters', ['period' => $period, 'export' => 'customers'])

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <x-admin.card><p class="text-xs uppercase text-mgv-muted">New customers</p><p class="mt-1 text-2xl font-semibold">{{ $summary['new_customers'] }}</p></x-admin.card>
        <x-admin.card><p class="text-xs uppercase text-mgv-muted">Customers with orders</p><p class="mt-1 text-2xl font-semibold">{{ $summary['customers_with_orders'] }}</p></x-admin.card>
        <x-admin.card><p class="text-xs uppercase text-mgv-muted">Guest orders</p><p class="mt-1 text-2xl font-semibold">{{ $summary['guest_orders'] }}</p></x-admin.card>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <x-admin.card title="Purchase summaries" :padding="false">
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead><tr><th>Customer</th><th>Orders</th><th>Gross spend</th></tr></thead>
                    <tbody class="divide-y divide-mgv-line">
                    @foreach ($purchases as $row)
                        <tr>
                            <td>
                                <div class="font-medium">{{ $row->name }}</div>
                                <div class="text-xs text-mgv-muted">{{ $row->email }}</div>
                            </td>
                            <td>{{ $row->order_count }}</td>
                            <td><x-money :amount="$row->gross_spend" /></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </x-admin.card>

        <x-admin.card title="New customers" :padding="false">
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead><tr><th>Name</th><th>Email</th><th>Joined</th></tr></thead>
                    <tbody class="divide-y divide-mgv-line">
                    @foreach ($newCustomers as $row)
                        <tr>
                            <td>{{ $row->name }}</td>
                            <td>{{ $row->email }}</td>
                            <td>{{ \Illuminate\Support\Carbon::parse($row->created_at)->toDateString() }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </x-admin.card>
    </div>
@endsection
