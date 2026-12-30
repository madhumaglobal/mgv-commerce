@extends('theme::layouts.auth')

@section('auth')
    <h1 class="sf-display text-2xl font-semibold">Verify email</h1>
    <p class="mt-2 text-sm text-sf-muted">Please verify your email address to continue.</p>
@endsection

@section('auth-form')
    <form method="post" action="{{ route('customer.verification.send') }}" class="space-y-4">
        @csrf
        <x-theme::button type="submit" class="w-full">Resend verification email</x-theme::button>
    </form>
@endsection
