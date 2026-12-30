@extends('layouts.admin')

@section('title', 'Attributes')
@section('page_title', 'Attributes')

@section('content')
    <x-admin.page-header title="Product attributes" description="Typed attributes power filtering and category-specific product data.">
        <x-slot:actions>
            @can('catalog.manage')
                <x-admin.button href="{{ route('admin.attributes.create') }}">Add attribute</x-admin.button>
            @endcan
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.card class="mb-6" title="Filters">
        <form method="get" class="grid gap-3 sm:grid-cols-[1fr_180px_auto_auto]">
            <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Search attributes" class="admin-input">
            <select name="type" class="admin-input">
                <option value="">All types</option>
                @foreach ($types as $type)
                    <option value="{{ $type->value }}" @selected($filters['type'] === $type->value)>{{ $type->label() }}</option>
                @endforeach
            </select>
            <x-admin.button type="submit">Filter</x-admin.button>
            <x-admin.button variant="secondary" href="{{ route('admin.attributes.index') }}">Reset</x-admin.button>
        </form>
    </x-admin.card>

    <x-admin.card title="Attributes" :padding="false">
        @if ($attributes->isEmpty())
            <x-admin.empty-state title="No attributes" description="Create text, number, select, color, or boolean attributes." />
        @else
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                    <tr>
                        <th>Name</th>
                        <th>Code</th>
                        <th>Type</th>
                        <th>Values</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody class="divide-y divide-mgv-line">
                    @foreach ($attributes as $attribute)
                        <tr>
                            <td class="font-medium">{{ $attribute->name }}</td>
                            <td class="text-xs text-mgv-muted">{{ $attribute->code }}</td>
                            <td>{{ $attribute->type->label() }}</td>
                            <td>{{ $attribute->values_count }}</td>
                            <td>
                                <x-admin.badge :tone="$attribute->is_active ? 'success' : 'neutral'">
                                    {{ $attribute->is_active ? 'Active' : 'Inactive' }}
                                </x-admin.badge>
                            </td>
                            <td class="text-right">
                                <x-admin.button variant="secondary" href="{{ route('admin.attributes.edit', $attribute) }}">Edit</x-admin.button>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-mgv-line px-5 py-4">{{ $attributes->links() }}</div>
        @endif
    </x-admin.card>
@endsection
