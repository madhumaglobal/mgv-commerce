@extends('layouts.admin')

@section('title', 'Edit role')
@section('page_title', 'Edit role')

@section('content')
    <x-admin.page-header
        title="Edit {{ $role->name }}"
        description="Toggle permissions for this role. Changes apply on next authorization check."
    />

    <x-admin.card>
        <form method="post" action="{{ route('admin.roles.update', $role) }}" data-loading>
            @csrf
            @method('PUT')

            <x-admin.input
                label="Name"
                name="name"
                :value="old('name', $role->name)"
                :disabled="$role->is_system"
                required
            />
            @if ($role->is_system)
                <input type="hidden" name="name" value="{{ $role->name }}">
                <p class="mb-4 -mt-2 text-xs text-mgv-muted">System role names are locked.</p>
            @endif

            <x-admin.input
                label="Description"
                name="description"
                :value="old('description', $role->description)"
            />

            <h2 class="mb-3 mt-2 text-sm font-semibold text-mgv-ink">Permissions</h2>
            <div class="grid max-h-[28rem] gap-2 overflow-y-auto rounded-xl border border-mgv-line p-3 sm:grid-cols-2">
                @foreach ($permissions as $permission)
                    <label class="flex items-start gap-2 rounded-lg px-2 py-2 hover:bg-slate-50">
                        <input
                            type="checkbox"
                            name="permissions[]"
                            value="{{ $permission->name }}"
                            class="mt-1 rounded border-mgv-line"
                            @checked($role->permissions->contains('name', $permission->name) || collect(old('permissions', []))->contains($permission->name))
                        >
                        <span>
                            <span class="block text-sm font-medium">{{ $permission->name }}</span>
                            <span class="block text-xs text-mgv-muted">{{ $permission->description }}</span>
                        </span>
                    </label>
                @endforeach
            </div>

            <div class="mt-6 flex gap-2">
                <x-admin.button type="submit">Save permissions</x-admin.button>
                <x-admin.button variant="secondary" href="{{ route('admin.roles.index') }}">Cancel</x-admin.button>
            </div>
        </form>
    </x-admin.card>
@endsection
