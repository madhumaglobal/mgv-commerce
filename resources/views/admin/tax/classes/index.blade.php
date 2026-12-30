@extends('layouts.admin')

@section('title', 'Tax classes')
@section('page_title', 'Tax classes')

@section('content')
    <x-admin.page-header title="Tax classes" description="Assign classes to products. Rates are configured separately by country/state — nothing is hardcoded.">
        <x-slot:actions>
            @can('tax.manage')
                <x-admin.button href="{{ route('admin.tax.classes.create') }}">Add class</x-admin.button>
                <x-admin.button variant="secondary" href="{{ route('admin.tax.rates.index') }}">Tax rates</x-admin.button>
            @endcan
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.card :padding="false">
        @if ($classes->isEmpty())
            <x-admin.empty-state title="No tax classes" description="Create a class such as standard or reduced." />
        @else
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead><tr><th>Name</th><th>Code</th><th>Rates</th><th>Status</th><th></th></tr></thead>
                    <tbody class="divide-y divide-mgv-line">
                    @foreach ($classes as $class)
                        <tr>
                            <td class="font-medium">{{ $class->name }}</td>
                            <td>{{ $class->code }}</td>
                            <td>{{ $class->rates_count }}</td>
                            <td><x-admin.badge :tone="$class->is_active ? 'success' : 'neutral'">{{ $class->is_active ? 'Active' : 'Inactive' }}</x-admin.badge></td>
                            <td class="text-right"><x-admin.button variant="secondary" href="{{ route('admin.tax.classes.edit', $class) }}">Edit</x-admin.button></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-mgv-line px-5 py-4">{{ $classes->links() }}</div>
        @endif
    </x-admin.card>
@endsection
