@extends('layouts.admin')

@section('title', 'Assign roles')
@section('page_title', 'Assign roles')

@section('content')
    <x-admin.page-header
        title="Roles for {{ $user->name }}"
        description="{{ $user->email }}"
    >
        <x-slot:actions>
            <x-admin.button variant="secondary" href="{{ route('admin.users.index') }}">Back to users</x-admin.button>
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.card title="Assign roles" description="Users may hold multiple roles. Permissions are merged.">
        <form method="post" action="{{ route('admin.users.roles.update', $user) }}" data-loading>
            @csrf
            @method('PUT')
            <div class="grid gap-3 sm:grid-cols-2">
                @foreach ($roles as $role)
                    <label class="flex items-start gap-3 rounded-xl border border-mgv-line p-3 hover:bg-slate-50">
                        <input
                            type="checkbox"
                            name="roles[]"
                            value="{{ $role->slug }}"
                            class="mt-1 rounded border-mgv-line"
                            @checked($user->roles->contains('slug', $role->slug))
                        >
                        <span>
                            <span class="block text-sm font-semibold">{{ $role->name }}</span>
                            <span class="mt-1 block text-xs text-mgv-muted">{{ $role->description }}</span>
                        </span>
                    </label>
                @endforeach
            </div>
            @error('roles')
                <p class="mt-3 text-sm text-mgv-danger">{{ $message }}</p>
            @enderror
            <div class="mt-6 flex gap-2">
                <x-admin.button type="submit">Save roles</x-admin.button>
                <x-admin.button variant="secondary" href="{{ route('admin.users.index') }}">Cancel</x-admin.button>
            </div>
        </form>
    </x-admin.card>
@endsection
