@extends('layouts.admin')

@section('title', 'Homepage sections')
@section('page_title', 'Homepage sections')

@section('content')
    <x-admin.page-header
        title="Homepage sections"
        description="Enable, configure, and reorder predefined section types. This is not a freeform page builder."
    />

    <x-admin.card title="Sections" :padding="false">
        @can('content.manage')
            <form method="post" action="{{ route('admin.content.sections.reorder') }}" class="space-y-3 border-b border-mgv-line px-4 py-4">
                @csrf
                <div class="text-sm font-medium text-mgv-ink">Reorder sections</div>
                <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($sections as $section)
                        <label class="flex items-center justify-between gap-3 rounded-lg border border-mgv-line px-3 py-2 text-sm">
                            <span class="truncate">{{ $section->name }}</span>
                            <input type="number" name="sort[{{ $section->id }}]" value="{{ $section->sort_order }}" min="0" class="admin-input w-20">
                        </label>
                    @endforeach
                </div>
                <x-admin.button type="submit" variant="secondary">Save order</x-admin.button>
            </form>
        @endcan

        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                <tr>
                    <th>Section</th>
                    <th>Type</th>
                    <th>Sort</th>
                    <th>Status</th>
                    <th></th>
                </tr>
                </thead>
                <tbody class="divide-y divide-mgv-line">
                @foreach ($sections as $section)
                    <tr>
                        <td class="font-medium">{{ $section->name }}</td>
                        <td class="text-sm text-mgv-muted">{{ $section->type->label() }}</td>
                        <td>{{ $section->sort_order }}</td>
                        <td>
                            <x-admin.badge :tone="$section->is_enabled ? 'success' : 'neutral'">
                                {{ $section->is_enabled ? 'Enabled' : 'Disabled' }}
                            </x-admin.badge>
                        </td>
                        <td class="text-right">
                            <a href="{{ route('admin.content.sections.edit', $section) }}" class="text-sm font-medium text-mgv-accent">Configure</a>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </x-admin.card>
@endsection
