@extends('layouts.admin-guest')
@section('title', 'Forgot password')
@section('content')
    <h1 class="text-xl font-semibold">Reset admin password</h1>
    <p class="mt-1 mb-5 text-sm text-mgv-muted">We will email a secure reset link if the account exists.</p>
    <form method="post" action="{{ route('admin.password.email') }}" data-loading>
        @csrf
        <x-admin.input label="Email" name="email" type="email" :value="old('email')" required />
        <x-admin.button type="submit">Email reset link</x-admin.button>
    </form>
@endsection