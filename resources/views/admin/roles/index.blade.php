@extends('layouts.admin')

@section('title', 'Roles')
@section('page_title', 'Roles')

@section('content')
    <x-admin.page-header
        title="Roles & permissions"
        description="System roles are seeded from the permission matrix. Assign permissions carefully."
    />

    <x-admin.card class="mb-6" title="Search">
        <form method="get" class="flex flex-col gap-3 sm:flex-row">
            <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Search roles" class="admin-input">
            <x-admin.button type="submit">Search</x-admin.button>
            <x-admin.button variant="secondary" href="{{ route('admin.roles.index') }}">Reset</x-admin.button>
        </form>
    </x-admin.card>

    <x-admin.card title="Roles" :padding="false">
        @if ($roles->isEmpty())
            <x-admin.empty-state title="No roles found" description="Seed roles with the RolesAndPermissionsSeeder." />
        @else
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                    <tr>
                        <th>Role</th>
                        <th>Permissions</th>
                        <th>Type</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody class="divide-y divide-mgv-line">
                    @foreach ($roles as $role)
                        <tr>
                            <td>
                                <div class="font-medium">{{ $role->name }}</div>
                                <div class="text-xs text-mgv-muted">{{ $role->description }}</div>
                            </td>
                            <td>{{ $role->permissions->count() }}</td>
                            <td>
                                <x-admin.badge :tone="$role->is_system ? 'neutral' : 'success'">
                                    {{ $role->is_system ? 'System' : 'Custom' }}
                                </x-admin.badge>
                            </td>
                            <td class="text-right">
                                @can('roles.manage')
                                    <x-admin.button variant="secondary" href="{{ route('admin.roles.edit', $role) }}">Edit</x-admin.button>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-mgv-line px-5 py-4">
                {{ $roles->links() }}
            </div>
        @endif
    </x-admin.card>
@endsection
