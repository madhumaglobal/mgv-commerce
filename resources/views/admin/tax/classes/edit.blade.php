@extends('layouts.admin')
@section('title', 'Edit '.$class->name)
@section('page_title', 'Edit tax class')
@section('content')
    <x-admin.page-header title="{{ $class->name }}">
        <x-slot:actions>
            @can('tax.manage')
                <form method="post" action="{{ route('admin.tax.classes.destroy', $class) }}" onsubmit="return confirm('Delete this tax class?')">@csrf @method('DELETE')<x-admin.button variant="danger" type="submit">Delete</x-admin.button></form>
            @endcan
        </x-slot:actions>
    </x-admin.page-header>
    <x-admin.card>
        <form method="post" action="{{ route('admin.tax.classes.update', $class) }}" data-loading>
            @csrf @method('PUT')
            <x-admin.input label="Code" name="code" :value="old('code', $class->code)" required />
            <x-admin.input label="Name" name="name" :value="old('name', $class->name)" required />
            <div class="mb-4"><label class="admin-label" for="description">Description</label><textarea id="description" name="description" class="admin-input" rows="3">{{ old('description', $class->description) }}</textarea></div>
            <label class="mb-4 flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $class->is_active))> Active</label>
            <div class="flex gap-3"><x-admin.button type="submit">Save</x-admin.button><x-admin.button variant="secondary" href="{{ route('admin.tax.classes.index') }}">Back</x-admin.button></div>
        </form>
    </x-admin.card>
@endsection
