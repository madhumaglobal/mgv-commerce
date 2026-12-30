@extends('layouts.admin-guest')
@section('title', 'Reset password')
@section('content')
    <h1 class="text-xl font-semibold">Choose a new password</h1>
    <form method="post" action="{{ route('admin.password.store') }}" class="mt-5" data-loading>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-admin.input label="Email" name="email" type="email" :value="old('email', $email)" required />
        <x-admin.input label="Password" name="password" type="password" required />
        <x-admin.input label="Confirm password" name="password_confirmation" type="password" required />
        <x-admin.button type="submit">Reset password</x-admin.button>
    </form>
@endsection