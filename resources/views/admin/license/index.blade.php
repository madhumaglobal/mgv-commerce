@extends('layouts.admin')

@section('title', 'Pro license')
@section('page_title', 'Pro license')

@section('content')
    <x-admin.page-header title="Pro license" description="Activate a Pro license for this site. The free MGV Commerce features stay available either way." />

    @if (session('error'))
        <x-admin.alert type="error">{{ session('error') }}</x-admin.alert>
    @endif

    <x-admin.card :title="$isPro ? 'Pro is active' : 'Activate Pro'">
        <x-slot:icon><x-vendor-logo /></x-slot:icon>
        @if ($isPro)
            <p class="mb-2 text-sm text-mgv-ink">This site is on MGV Commerce Pro{{ $prefix !== '' ? ' · '.$prefix : '' }}.</p>
            @if (filled($expiresAt))
                <p class="text-sm text-mgv-muted">License valid until {{ \Illuminate\Support\Carbon::parse($expiresAt)->toDayDateTimeString() }}.</p>
            @endif
            <form method="post" action="{{ route('admin.license.remove') }}" class="mt-4">
                @csrf
                <button type="submit" class="admin-btn-secondary">Remove license from this site</button>
            </form>
        @else
            <p class="text-sm text-mgv-muted">Ask for Pro on the product page, then paste the license key here. Free features keep working without a license.</p>
            <p class="mt-2 text-sm"><a href="{{ $vendor['pro_url'] }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-mgv-accent">Open the MGV Commerce product page</a></p>
            <form method="post" action="{{ route('admin.license.activate') }}" class="mt-4 max-w-xl">
                @csrf
                <x-admin.input label="Pro license key" name="license_key" :value="old('license_key')" required maxlength="191" autocomplete="off" />
                <button type="submit" class="admin-btn-primary">Activate Pro</button>
            </form>
        @endif
    </x-admin.card>
@endsection
