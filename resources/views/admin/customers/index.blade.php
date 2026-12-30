@extends('layouts.admin')

@section('title', 'Customers')
@section('page_title', 'Customers')

@section('content')
    <x-admin.page-header title="Customers" description="Search, filter, and manage storefront customer accounts.">
        <x-slot:actions>
            @can('customers.manage')
                <x-admin.button href="{{ route('admin.customers.create') }}">Add customer</x-admin.button>
            @endcan
            <x-admin.button variant="secondary" href="{{ route('admin.customers.groups.index') }}">Groups</x-admin.button>
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.card class="mb-6">
        <form method="get" class="flex flex-wrap items-end gap-3">
            <x-admin.input label="Search" name="q" :value="$filters['q']" placeholder="Name, email, phone, ID" />
            <div>
                <label class="mb-1 block text-sm font-medium" for="status">Status</label>
                <select id="status" name="status" class="admin-input">
                    <option value="">All</option>
                    <option value="active" @selected(($filters['status'] ?? '') === 'active')>Active</option>
                    <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Inactive</option>
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium" for="verified">Verified</label>
                <select id="verified" name="verified" class="admin-input">
                    <option value="">All</option>
                    <option value="yes" @selected(($filters['verified'] ?? '') === 'yes')>Verified</option>
                    <option value="no" @selected(($filters['verified'] ?? '') === 'no')>Unverified</option>
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium" for="group_id">Group</label>
                <select id="group_id" name="group_id" class="admin-input">
                    <option value="">All groups</option>
                    @foreach ($groups as $group)
                        <option value="{{ $group->id }}" @selected((string) ($filters['group_id'] ?? '') === (string) $group->id)>{{ $group->name }}</option>
                    @endforeach
                </select>
            </div>
            <x-admin.button type="submit">Filter</x-admin.button>
        </form>
    </x-admin.card>

    <x-admin.card :padding="false">
        @if ($customers->isEmpty())
            <x-admin.empty-state title="No customers" description="Registered shoppers and admin-created accounts appear here." />
        @else
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Groups</th>
                        <th>Orders</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody class="divide-y divide-mgv-line">
                    @foreach ($customers as $customer)
                        <tr>
                            <td class="font-medium">{{ $customer->name }}</td>
                            <td>{{ $customer->email ?: '—' }}</td>
                            <td>{{ $customer->groups->pluck('name')->join(', ') ?: '—' }}</td>
                            <td>{{ $customer->orders_count }}</td>
                            <td>
                                <x-admin.badge :tone="$customer->is_active ? 'success' : 'neutral'">{{ $customer->is_active ? 'Active' : 'Inactive' }}</x-admin.badge>
                                @if ($customer->email_verified_at)
                                    <x-admin.badge tone="success">Verified</x-admin.badge>
                                @endif
                            </td>
                            <td class="text-right">
                                <x-admin.button variant="secondary" href="{{ route('admin.customers.show', $customer) }}">Open</x-admin.button>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-mgv-line px-5 py-4">{{ $customers->links() }}</div>
        @endif
    </x-admin.card>
@endsection
