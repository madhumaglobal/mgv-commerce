@extends('layouts.admin')

@section('title', 'Customer groups')
@section('page_title', 'Customer groups')

@section('content')
    <x-admin.page-header title="Customer groups" description="Segment customers for promotions and admin filtering.">
        <x-slot:actions>
            @can('customers.manage')
                <x-admin.button href="{{ route('admin.customers.groups.create') }}">Add group</x-admin.button>
            @endcan
            <x-admin.button variant="secondary" href="{{ route('admin.customers.index') }}">Customers</x-admin.button>
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.card class="mb-6">
        <form method="get" class="flex flex-wrap items-end gap-3">
            <x-admin.input label="Search" name="q" :value="$filters['q']" />
            <x-admin.button type="submit">Filter</x-admin.button>
        </form>
    </x-admin.card>

    <x-admin.card :padding="false">
        @if ($groups->isEmpty())
            <x-admin.empty-state title="No groups" description="Create groups such as wholesale or VIP." />
        @else
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead><tr><th>Name</th><th>Code</th><th>Customers</th><th>Status</th><th></th></tr></thead>
                    <tbody class="divide-y divide-mgv-line">
                    @foreach ($groups as $group)
                        <tr>
                            <td class="font-medium">{{ $group->name }}</td>
                            <td>{{ $group->code }}</td>
                            <td>{{ $group->customers_count }}</td>
                            <td><x-admin.badge :tone="$group->is_active ? 'success' : 'neutral'">{{ $group->is_active ? 'Active' : 'Inactive' }}</x-admin.badge></td>
                            <td class="text-right"><x-admin.button variant="secondary" href="{{ route('admin.customers.groups.edit', $group) }}">Edit</x-admin.button></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-mgv-line px-5 py-4">{{ $groups->links() }}</div>
        @endif
    </x-admin.card>
@endsection
