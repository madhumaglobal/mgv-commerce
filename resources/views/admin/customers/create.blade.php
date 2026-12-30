@extends('layouts.admin')

@section('title', 'Create customer')
@section('page_title', 'Create customer')

@section('content')
    <x-admin.page-header title="Create customer" description="Create a storefront account manually." />

    <x-admin.card>
        <form method="post" action="{{ route('admin.customers.store') }}" class="space-y-4" data-loading>
            @csrf
            <x-admin.input label="Name" name="name" :value="old('name')" required />
            <x-admin.input label="Email" name="email" type="email" :value="old('email')" required />
            <x-admin.input label="Phone" name="phone" :value="old('phone')" />
            <x-admin.input label="Password" name="password" type="password" required />
            <x-admin.input label="Confirm password" name="password_confirmation" type="password" required />
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', true))> Active</label>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="mark_verified" value="1" @checked(old('mark_verified'))> Mark email verified</label>
            <div>
                <label class="mb-1 block text-sm font-medium">Groups</label>
                <div class="space-y-2">
                    @foreach ($groups as $group)
                        <label class="flex items-center gap-2 text-sm">
                            <input type="checkbox" name="group_ids[]" value="{{ $group->id }}" @checked(collect(old('group_ids', []))->contains($group->id))>
                            {{ $group->name }}
                        </label>
                    @endforeach
                </div>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium" for="notes">Internal notes</label>
                <textarea id="notes" name="notes" rows="3" class="admin-input">{{ old('notes') }}</textarea>
            </div>
            <x-admin.button type="submit">Create customer</x-admin.button>
        </form>
    </x-admin.card>
@endsection
