@extends('layouts.admin')

@section('title', 'Edit · '.$group->name)
@section('page_title', $group->name)

@section('content')
    <x-admin.page-header :title="$group->name" :description="$group->customers_count.' customers'" />
    <x-admin.card>
        <form method="post" action="{{ route('admin.customers.groups.update', $group) }}" class="space-y-4" data-loading>
            @csrf @method('PUT')
            <x-admin.input label="Name" name="name" :value="old('name', $group->name)" required />
            <x-admin.input label="Code" name="code" :value="old('code', $group->code)" required />
            <div>
                <label class="mb-1 block text-sm font-medium" for="description">Description</label>
                <textarea id="description" name="description" rows="3" class="admin-input">{{ old('description', $group->description) }}</textarea>
            </div>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $group->is_active))> Active</label>
            <div class="flex flex-wrap gap-3">
                <x-admin.button type="submit">Save group</x-admin.button>
            </div>
        </form>
        @can('customers.manage')
            <form method="post" action="{{ route('admin.customers.groups.destroy', $group) }}" class="mt-6" onsubmit="return confirm('Delete this group?');">
                @csrf @method('DELETE')
                <x-admin.button type="submit" variant="danger">Delete group</x-admin.button>
            </form>
        @endcan
    </x-admin.card>
@endsection
