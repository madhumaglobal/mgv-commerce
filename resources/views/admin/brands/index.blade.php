@extends('layouts.admin')

@section('title', 'Brands')
@section('page_title', 'Brands')

@section('content')
    <x-admin.page-header title="Brands" description="Manage product brands and brand SEO.">
        <x-slot:actions>
            @can('brands.manage')
                <x-admin.button href="{{ route('admin.brands.create') }}">Add brand</x-admin.button>
            @endcan
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.card class="mb-6" title="Search">
        <form method="get" class="flex flex-col gap-3 sm:flex-row">
            <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Search brands" class="admin-input">
            <x-admin.button type="submit">Search</x-admin.button>
            <x-admin.button variant="secondary" href="{{ route('admin.brands.index') }}">Reset</x-admin.button>
        </form>
    </x-admin.card>

    <x-admin.card title="Brands" :padding="false">
        @if ($brands->isEmpty())
            <x-admin.empty-state title="No brands found" description="Create a brand to associate with products." />
        @else
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                    <tr>
                        <th>Name</th>
                        <th>Sort</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody class="divide-y divide-mgv-line">
                    @foreach ($brands as $brand)
                        <tr>
                            <td>
                                <div class="font-medium">{{ $brand->name }}</div>
                                <div class="text-xs text-mgv-muted">/{{ $brand->slug }}</div>
                            </td>
                            <td>{{ $brand->sort_order }}</td>
                            <td>
                                <x-admin.badge :tone="$brand->is_active ? 'success' : 'neutral'">
                                    {{ $brand->is_active ? 'Active' : 'Inactive' }}
                                </x-admin.badge>
                            </td>
                            <td class="text-right">
                                <x-admin.button variant="secondary" href="{{ route('admin.brands.edit', $brand) }}">Edit</x-admin.button>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-mgv-line px-5 py-4">{{ $brands->links() }}</div>
        @endif
    </x-admin.card>
@endsection
