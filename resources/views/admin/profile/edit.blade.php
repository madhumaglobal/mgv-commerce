@extends('layouts.admin')

@section('title', 'Profile')
@section('page_title', 'Profile')

@section('content')
    <x-admin.page-header
        title="Your profile"
        description="Update account details and password for this admin user."
    />

    <div class="grid gap-6 lg:grid-cols-2">
        <x-admin.card title="Profile details">
            <form method="post" action="{{ route('admin.profile.update') }}" data-loading>
                @csrf
                @method('PATCH')
                <x-admin.input label="Name" name="name" :value="old('name', $user->name)" required />
                <x-admin.input label="Email" name="email" type="email" :value="old('email', $user->email)" required />
                <x-admin.button type="submit">Save profile</x-admin.button>
            </form>
        </x-admin.card>

        <x-admin.card title="Password">
            <form method="post" action="{{ route('admin.profile.password') }}" data-loading>
                @csrf
                @method('PUT')
                <x-admin.input label="Current password" name="current_password" type="password" required />
                <x-admin.input label="New password" name="password" type="password" required />
                <x-admin.input label="Confirm password" name="password_confirmation" type="password" required />
                <x-admin.button type="submit">Update password</x-admin.button>
            </form>
        </x-admin.card>
    </div>
@endsection
