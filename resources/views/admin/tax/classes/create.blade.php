@extends('layouts.admin')
@section('title', 'Create tax class')
@section('page_title', 'Create tax class')
@section('content')
    <x-admin.card>
        <form method="post" action="{{ route('admin.tax.classes.store') }}" data-loading>
            @csrf
            <x-admin.input label="Code" name="code" :value="old('code')" required />
            <x-admin.input label="Name" name="name" :value="old('name')" required />
            <div class="mb-4"><label class="admin-label" for="description">Description</label><textarea id="description" name="description" class="admin-input" rows="3">{{ old('description') }}</textarea></div>
            <label class="mb-4 flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', true))> Active</label>
            <div class="flex gap-3"><x-admin.button type="submit">Create</x-admin.button><x-admin.button variant="secondary" href="{{ route('admin.tax.classes.index') }}">Cancel</x-admin.button></div>
        </form>
    </x-admin.card>
@endsection
