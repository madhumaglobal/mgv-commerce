@extends('layouts.admin')
@section('title', 'Suppliers')
@section('page_title', 'Suppliers')
@section('content')
    <x-admin.page-header title="Suppliers" description="Who you buy stock from.">
        <x-slot:actions>
            @can('purchases.manage')
                <x-admin.button href="{{ route('admin.suppliers.create') }}">Add supplier</x-admin.button>
            @endcan
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.card class="mb-6">
        <form method="get" class="flex flex-col gap-3 sm:flex-row">
            <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Search by name or phone" aria-label="Search suppliers" class="admin-input">
            <x-admin.button type="submit">Search</x-admin.button>
        </form>
    </x-admin.card>

    <x-admin.card :padding="false">
        @if ($suppliers->isEmpty())
            <x-admin.empty-state title="No suppliers" description="Add a supplier to record who each purchase came from." />
        @else
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead><tr><th>Name</th><th>Phone</th><th>Purchases</th><th>Status</th><th></th></tr></thead>
                    <tbody class="divide-y divide-mgv-line">
                        @foreach ($suppliers as $supplier)
                            <tr>
                                <td class="font-medium">{{ $supplier->name }}</td>
                                <td>{{ $supplier->phone ?? '—' }}</td>
                                <td><a href="{{ route('admin.purchases.index', ['supplier_id' => $supplier->id]) }}" class="font-semibold text-mgv-accent hover:underline">{{ $supplier->purchases_count }}</a></td>
                                <td><x-admin.badge :tone="$supplier->is_active ? 'success' : 'neutral'">{{ $supplier->is_active ? 'Active' : 'Inactive' }}</x-admin.badge></td>
                                <td class="text-right">
                                    @can('purchases.manage')
                                        <x-admin.button variant="secondary" href="{{ route('admin.suppliers.edit', $supplier) }}">Edit</x-admin.button>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-mgv-line px-5 py-4">{{ $suppliers->links() }}</div>
        @endif
    </x-admin.card>
@endsection
