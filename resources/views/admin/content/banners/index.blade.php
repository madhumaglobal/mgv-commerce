@extends('layouts.admin')

@section('title', 'Banners')
@section('page_title', 'Banners')

@section('content')
    <x-admin.page-header title="Banners" description="Hero and promotional banners for predefined homepage sections.">
        <x-slot:actions>
            @can('content.manage')
                <x-admin.button href="{{ route('admin.content.banners.create') }}">Add banner</x-admin.button>
            @endcan
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.card class="mb-6" title="Search">
        <form method="get" class="flex flex-col gap-3 sm:flex-row">
            <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Search banners" class="admin-input">
            <x-admin.button type="submit">Search</x-admin.button>
            <x-admin.button variant="secondary" href="{{ route('admin.content.banners.index') }}">Reset</x-admin.button>
        </form>
    </x-admin.card>

    <x-admin.card title="Banners" :padding="false">
        @if ($banners->isEmpty())
            <x-admin.empty-state title="No banners found" description="Create a banner, then attach it to a homepage section." />
        @else
            @can('content.manage')
                <form method="post" action="{{ route('admin.content.banners.reorder') }}" class="space-y-3 border-b border-mgv-line px-4 py-4">
                    @csrf
                    <div class="text-sm font-medium text-mgv-ink">Reorder banners</div>
                    <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($banners as $banner)
                            <label class="flex items-center justify-between gap-3 rounded-lg border border-mgv-line px-3 py-2 text-sm">
                                <span class="truncate">{{ $banner->name }}</span>
                                <input type="number" name="sort[{{ $banner->id }}]" value="{{ $banner->sort_order }}" min="0" class="admin-input w-20">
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
                        <th>Name</th>
                        <th>Sort</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody class="divide-y divide-mgv-line">
                    @foreach ($banners as $banner)
                        <tr>
                            <td>
                                <div class="font-medium">{{ $banner->name }}</div>
                                <div class="text-xs text-mgv-muted">{{ $banner->title }}</div>
                            </td>
                            <td>{{ $banner->sort_order }}</td>
                            <td>
                                <x-admin.badge :tone="$banner->is_published ? 'success' : 'neutral'">
                                    {{ $banner->is_published ? 'Published' : 'Unpublished' }}
                                </x-admin.badge>
                            </td>
                            <td class="text-right">
                                <a href="{{ route('admin.content.banners.edit', $banner) }}" class="text-sm font-medium text-mgv-accent">Edit</a>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-4">{{ $banners->links() }}</div>
        @endif
    </x-admin.card>
@endsection
