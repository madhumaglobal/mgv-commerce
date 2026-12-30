@extends('theme::layouts.auth')

@section('auth')
    <h1 class="sf-display text-2xl font-semibold">Create account</h1>
    <p class="mt-2 text-sm text-sf-muted">Register to track orders and manage your profile.</p>
@endsection

@section('auth-form')
    <form method="post" action="{{ route('customer.register.store') }}" class="space-y-4">
        @csrf
        <div>
            <label class="sf-label" for="name">Name</label>
            <input id="name" type="text" name="name" autocomplete="name" value="{{ old('name') }}" required class="sf-input">
        </div>
        <div>
            <label class="sf-label" for="email">Email</label>
            <input id="email" type="email" name="email" autocomplete="email" value="{{ old('email') }}" required class="sf-input">
        </div>
        <div>
            <label class="sf-label" for="password">Password</label>
            <input id="password" type="password" name="password" autocomplete="new-password" required class="sf-input">
        </div>
        <div>
            <label class="sf-label" for="password_confirmation">Confirm password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required class="sf-input">
        </div>
        <x-theme::button type="submit" class="w-full">Register</x-theme::button>
    </form>
@endsection

@section('auth-links')
        Already have an account?
        <a href="{{ route('customer.login') }}" class="sf-link">Sign in</a>
@endsection
