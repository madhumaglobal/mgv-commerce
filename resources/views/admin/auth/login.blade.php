@extends('layouts.admin-guest')

@section('title', 'Admin login')

@section('content')
    <h1 class="text-xl font-semibold text-mgv-ink">Admin login</h1>
    <p class="mt-1 mb-5 text-sm text-mgv-muted">Staff access only. Customers use the storefront account area.</p>

    <form method="post" action="{{ route('admin.login.store') }}" data-loading data-loading-text="Signing in…">
        @csrf
        <x-admin.input label="Email" name="email" type="email" :value="old('email')" required autofocus />
        <x-admin.input label="Password" name="password" type="password" required />
        <label class="mb-4 flex items-center gap-2 text-sm text-slate-600">
            <input type="checkbox" name="remember" value="1" class="rounded border-mgv-line">
            Remember me
        </label>
        <div class="flex items-center justify-between gap-3">
            <x-admin.button type="submit">Sign in</x-admin.button>
            <a href="{{ route('admin.password.request') }}" class="text-sm text-mgv-accent hover:underline">Forgot password?</a>
        </div>
    </form>
@endsection