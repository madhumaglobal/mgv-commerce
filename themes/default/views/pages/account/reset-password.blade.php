@extends('theme::layouts.auth')

@section('auth')
    <h1 class="sf-display text-2xl font-semibold">Reset password</h1>
@endsection

@section('auth-form')
    <form method="post" action="{{ route('customer.password.store') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div>
            <label class="sf-label" for="email">Email</label>
            <input id="email" type="email" name="email" autocomplete="email" value="{{ old('email', $email ?? '') }}" required class="sf-input">
        </div>
        <div>
            <label class="sf-label" for="password">New password</label>
            <input id="password" type="password" name="password" autocomplete="new-password" required class="sf-input">
        </div>
        <div>
            <label class="sf-label" for="password_confirmation">Confirm password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required class="sf-input">
        </div>
        <x-theme::button type="submit" class="w-full">Reset password</x-theme::button>
    </form>
@endsection
