@extends('layouts.admin')

@section('title', 'Users')
@section('page_title', 'Users')

@section('content')
    <x-admin.page-header
        title="Admin users"
        description="Manage staff accounts, activation, and role assignment."
    />

    <x-admin.card class="mb-6" title="Search & filters">
        <form method="get" class="grid gap-4 md:grid-cols-4">
            <div class="md:col-span-2">
                <label class="admin-label" for="q">Search</label>
                <input id="q" name="q" type="search" value="{{ $filters['q'] }}" placeholder="Name or email" class="admin-input">
            </div>
            <div>
                <label class="admin-label" for="status">Status</label>
                <select id="status" name="status" class="admin-input">
                    <option value="">All</option>
                    <option value="active" @selected($filters['status'] === 'active')>Active</option>
                    <option value="inactive" @selected($filters['status'] === 'inactive')>Inactive</option>
                </select>
            </div>
            <div>
                <label class="admin-label" for="role">Role</label>
                <select id="role" name="role" class="admin-input">
                    <option value="">All roles</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->slug }}" @selected($filters['role'] === $role->slug)>{{ $role->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-4 flex flex-wrap gap-2">
                <x-admin.button type="submit">Apply filters</x-admin.button>
                <x-admin.button variant="secondary" href="{{ route('admin.users.index') }}">Reset</x-admin.button>
            </div>
        </form>
    </x-admin.card>

    <x-admin.card title="Users" :padding="false">
        @if ($users->isEmpty())
            <x-admin.empty-state
                title="No users match"
                description="Try clearing filters or invite a staff member once user creation is available."
            />
        @else
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Roles</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody class="divide-y divide-mgv-line">
                    @foreach ($users as $user)
                        <tr>
                            <td class="font-medium">{{ $user->name }}</td>
                            <td>{{ $user->email }}</td>
                            <td>
                                <div class="flex flex-wrap gap-1">
                                    @forelse ($user->roles as $role)
                                        <x-admin.badge>{{ $role->name }}</x-admin.badge>
                                    @empty
                                        <span class="text-mgv-muted">None</span>
                                    @endforelse
                                </div>
                            </td>
                            <td>
                                <x-admin.badge :tone="$user->is_active ? 'success' : 'danger'">
                                    {{ $user->is_active ? 'Active' : 'Inactive' }}
                                </x-admin.badge>
                            </td>
                            <td class="text-right">
                                <div class="flex justify-end gap-2">
                                    @can('users.assign-roles')
                                        <x-admin.button variant="secondary" href="{{ route('admin.users.roles.edit', $user) }}">Roles</x-admin.button>
                                    @endcan
                                    @can('users.deactivate')
                                        <form method="post" action="{{ route('admin.users.activation', $user) }}" data-loading>
                                            @csrf
                                            @method('PATCH')
                                            <x-admin.button :variant="$user->is_active ? 'danger' : 'secondary'" type="submit">
                                                {{ $user->is_active ? 'Deactivate' : 'Activate' }}
                                            </x-admin.button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-mgv-line px-5 py-4">
                {{ $users->links() }}
            </div>
        @endif
    </x-admin.card>
@endsection
