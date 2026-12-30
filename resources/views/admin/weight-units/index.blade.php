@extends('layouts.admin')

@section('title', 'Units')
@section('page_title', 'Units')

@section('content')
    <x-admin.page-header title="Units" description="Weight products are sold and priced in one of these units. Kilograms to shipping uses the kilograms-per-unit factor.">
        <x-slot:actions>
            @can('products.manage')
                <x-admin.button href="{{ route('admin.weight-units.create') }}">Add unit</x-admin.button>
            @endcan
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.card title="Units" :padding="false">
        @if ($units->isEmpty())
            <x-admin.empty-state title="No units yet" description="Add a unit before selling products by weight." />
        @else
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                    <tr>
                        <th>Name</th>
                        <th>Shown as</th>
                        <th>Kilograms per unit</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody class="divide-y divide-mgv-line">
                    @foreach ($units as $unit)
                        <tr>
                            <td>
                                <div class="font-medium">{{ $unit->displayName() }}</div>
                                <div class="text-xs text-mgv-muted">{{ $unit->is_system ? 'Built-in' : 'Custom' }}</div>
                            </td>
                            <td>{{ $unit->displaySymbol() }}</td>
                            <td>{{ rtrim(rtrim((string) $unit->kg_factor, '0'), '.') }}</td>
                            <td>
                                <x-admin.badge :tone="$unit->is_active ? 'success' : 'neutral'">
                                    {{ $unit->is_active ? 'Active' : 'Inactive' }}
                                </x-admin.badge>
                            </td>
                            <td class="text-right">
                                <x-admin.button variant="secondary" href="{{ route('admin.weight-units.edit', $unit) }}">Edit</x-admin.button>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-admin.card>
@endsection
