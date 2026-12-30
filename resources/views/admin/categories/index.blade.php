@extends('layouts.admin')

@section('title', 'Categories')
@section('page_title', 'Categories')

@section('content')
    <x-admin.page-header
        title="Categories"
        description="Unlimited nested taxonomy for merchandising. Parent changes rebuild the tree path."
    >
        <x-slot:actions>
            @can('categories.manage')
                <x-admin.button href="{{ route('admin.categories.create') }}">Add category</x-admin.button>
            @endcan
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.card title="Category tree" :padding="false">
        @if ($tree === [])
            <x-admin.empty-state title="No categories yet" description="Create a root category to start the taxonomy." />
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
                    @include('admin.categories.partials.tree-nodes', ['nodes' => $tree])
                    </tbody>
                </table>
            </div>
        @endif
    </x-admin.card>
@endsection
