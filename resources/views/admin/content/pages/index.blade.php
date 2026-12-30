@extends('layouts.admin')

@section('title', 'Pages')
@section('page_title', 'Pages')

@section('content')
    <x-admin.page-header title="Pages" description="Static storefront pages with SEO and publish controls. System pages cannot be deleted.">
        <x-slot:actions>
            @can('content.manage')
                <x-admin.button href="{{ route('admin.content.pages.create') }}">Add page</x-admin.button>
            @endcan
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.card class="mb-6" title="Search">
        <form method="get" class="flex flex-col gap-3 sm:flex-row">
            <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Search pages" class="admin-input">
            <x-admin.button type="submit">Search</x-admin.button>
            <x-admin.button variant="secondary" href="{{ route('admin.content.pages.index') }}">Reset</x-admin.button>
        </form>
    </x-admin.card>

    <x-admin.card title="Pages" :padding="false">
        @if ($pages->isEmpty())
            <x-admin.empty-state title="No pages found" description="Create a custom page or seed system defaults." />
        @else
            @can('content.manage')
                <form method="post" action="{{ route('admin.content.pages.reorder') }}" class="space-y-3 border-b border-mgv-line px-4 py-4">
                    @csrf
                    <div class="text-sm font-medium text-mgv-ink">Reorder pages</div>
                    <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($pages as $page)
                            <label class="flex items-center justify-between gap-3 rounded-lg border border-mgv-line px-3 py-2 text-sm">
                                <span class="truncate">{{ $page->title }}</span>
                                <input type="number" name="sort[{{ $page->id }}]" value="{{ $page->sort_order }}" min="0" class="admin-input w-20">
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
                        <th>Title</th>
                        <th>Sort</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody class="divide-y divide-mgv-line">
                    @foreach ($pages as $page)
                        <tr>
                            <td>
                                <div class="font-medium">{{ $page->title }}</div>
                                <div class="text-xs text-mgv-muted">/pages/{{ $page->slug }} @if ($page->is_system) · System @endif</div>
                            </td>
                            <td>{{ $page->sort_order }}</td>
                            <td>
                                <x-admin.badge :tone="$page->is_published ? 'success' : 'neutral'">
                                    {{ $page->is_published ? 'Published' : 'Unpublished' }}
                                </x-admin.badge>
                            </td>
                            <td class="text-right">
                                <a href="{{ route('admin.content.pages.edit', $page) }}" class="text-sm font-medium text-mgv-accent">Edit</a>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-4">{{ $pages->links() }}</div>
        @endif
    </x-admin.card>
@endsection
