@extends('layouts.admin')

@section('title', 'Create customer group')
@section('page_title', 'Create customer group')

@section('content')
    <x-admin.page-header title="Create customer group" />
    <x-admin.card>
        <form method="post" action="{{ route('admin.customers.groups.store') }}" class="space-y-4" data-loading>
            @csrf
            <x-admin.input label="Name" name="name" :value="old('name')" required />
            <x-admin.input label="Code" name="code" :value="old('code')" help="Optional. Auto-generated from the name when blank." />
            <div>
                <label class="mb-1 block text-sm font-medium" for="description">Description</label>
                <textarea id="description" name="description" rows="3" class="admin-input">{{ old('description') }}</textarea>
            </div>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', true))> Active</label>
            <x-admin.button type="submit">Create group</x-admin.button>
        </form>
    </x-admin.card>
@endsection
