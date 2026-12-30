@extends('theme::layouts.auth')

@section('auth')
    <h1 class="sf-display text-2xl font-semibold">Forgot password</h1>
    <p class="mt-2 text-sm text-sf-muted">We will email a reset link if the account exists.</p>
@endsection

@section('auth-form')
    <form method="post" action="{{ route('customer.password.email') }}" class="space-y-4">
        @csrf
        <div>
            <label class="sf-label" for="email">Email</label>
            <input id="email" type="email" name="email" autocomplete="email" value="{{ old('email') }}" required class="sf-input">
        </div>
        <x-theme::button type="submit" class="w-full">Email reset link</x-theme::button>
    </form>
@endsection

@section('auth-links')
    <a href="{{ route('customer.login') }}" class="sf-link">Back to sign in</a>
@endsection
