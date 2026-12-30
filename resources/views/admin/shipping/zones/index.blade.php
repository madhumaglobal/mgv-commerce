@extends('layouts.admin')
@section('title', 'Shipping zones')
@section('page_title', 'Shipping zones')
@section('content')
    <x-admin.page-header title="Shipping zones" description="Restrict methods by country and state. Flat, free, and weight-based methods are supported.">
        <x-slot:actions>
            @can('shipping.manage')
                <x-admin.button href="{{ route('admin.shipping.zones.create') }}">Add zone</x-admin.button>
            @endcan
            <x-admin.button variant="secondary" href="{{ route('admin.shipping.shipments.index') }}">Shipments</x-admin.button>
        </x-slot:actions>
    </x-admin.page-header>
    <x-admin.card :padding="false">
        @if ($zones->isEmpty())
            <x-admin.empty-state title="No shipping zones" description="Until zones exist, checkout falls back to store flat-rate settings." />
        @else
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead><tr><th>Name</th><th>Locations</th><th>Methods</th><th>Status</th><th></th></tr></thead>
                    <tbody class="divide-y divide-mgv-line">
                    @foreach ($zones as $zone)
                        <tr>
                            <td class="font-medium">{{ $zone->name }}</td>
                            <td>{{ $zone->locations_count }}</td>
                            <td>{{ $zone->methods_count }}</td>
                            <td><x-admin.badge :tone="$zone->is_active ? 'success' : 'neutral'">{{ $zone->is_active ? 'Active' : 'Inactive' }}</x-admin.badge></td>
                            <td class="text-right"><x-admin.button variant="secondary" href="{{ route('admin.shipping.zones.edit', $zone) }}">Edit</x-admin.button></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-mgv-line px-5 py-4">{{ $zones->links() }}</div>
        @endif
    </x-admin.card>
@endsection
