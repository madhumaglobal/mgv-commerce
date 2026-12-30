@extends('theme::layouts.auth')

@section('auth')
    <h1 class="sf-display text-2xl font-semibold">Sign in</h1>
    <p class="mt-2 text-sm text-sf-muted">Access your customer account.</p>
@endsection

@section('auth-form')
    <form method="post" action="{{ route('customer.login.store') }}" class="space-y-4">
        @csrf
        <div>
            <label class="sf-label" for="email">Email</label>
            <input id="email" type="email" name="email" autocomplete="email" value="{{ old('email') }}" required class="sf-input">
        </div>
        <div>
            <label class="sf-label" for="password">Password</label>
            <input id="password" type="password" name="password" autocomplete="current-password" required class="sf-input">
        </div>
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="remember" value="1"> Remember me
        </label>
        <x-theme::button type="submit" class="w-full">Sign in</x-theme::button>
    </form>
@endsection

@section('auth-links')
        <a href="{{ route('customer.password.request') }}" class="sf-link">Forgot password?</a>
        @if ($customerRegistration ?? true)
            ·
            <a href="{{ route('customer.register') }}" class="sf-link">Register</a>
        @endif
@endsection
