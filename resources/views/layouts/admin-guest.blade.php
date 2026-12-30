<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin') — {{ config('mgv.name', 'MGV Commerce') }}</title>
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body class="admin-body">
<div class="min-h-screen bg-gradient-to-br from-slate-100 via-slate-50 to-teal-50">
    <div class="mx-auto flex min-h-screen max-w-md flex-col justify-center px-4 py-10">
        <div class="mb-6 text-center">
            <x-vendor-logo size="lg" class="mb-3" />
            <div class="text-xl font-semibold text-mgv-ink">{{ config('mgv.name', 'MGV Commerce') }}</div>
            <div class="mt-1 text-sm text-mgv-muted">Administration</div>
        </div>

        @if (session('status'))
            <x-admin.alert type="success">{{ session('status') }}</x-admin.alert>
        @endif

        @if ($errors->any())
            <x-admin.alert type="error">
                <ul class="list-disc space-y-1 pl-4">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-admin.alert>
        @endif

        <div class="admin-card p-6">
            @yield('content')
        </div>
        <p class="mt-4 text-center text-sm text-mgv-muted">
            Build with
            <a href="{{ app(\App\Services\MgOne\VendorOfferCatalog::class)->vendor()['product_url'] }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-mgv-ink hover:underline">MGV Commerce</a>
            <span class="mt-1 block text-xs font-medium">Version {{ app(\App\Core\Version\ApplicationVersion::class)->current() }}</span>
        </p>
    </div>
</div>
</body>
</html>
