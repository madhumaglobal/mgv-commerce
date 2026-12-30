@extends('layouts.admin-guest')
@section('title', 'Verify email')
@section('content')
    <h1 class="text-xl font-semibold">Verify your email</h1>
    <p class="mt-2 mb-5 text-sm text-mgv-muted">Confirm your email address to continue to the administration panel.</p>
    <form method="post" action="{{ route('admin.verification.send') }}" data-loading>
        @csrf
        <x-admin.button type="submit">Resend verification email</x-admin.button>
    </form>
@endsection