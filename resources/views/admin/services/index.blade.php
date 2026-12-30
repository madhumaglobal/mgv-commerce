@extends('layouts.admin')

@section('title', 'Services')
@section('page_title', 'Services')

@section('content')
    <x-admin.page-header title="Services" description="Upgrade this site, or request a different service." />

    @if (! $signedIn)
        <x-admin.alert type="info">
            Sign in with your support account on the <a href="{{ route('admin.support.index') }}" class="font-semibold underline">Support</a> page before sending a service request.
        </x-admin.alert>
    @endif

    <x-admin.card title="MGV Commerce plans" class="mb-4">
        <x-slot:icon><x-vendor-logo /></x-slot:icon>
        <div class="grid gap-3">
            @foreach ($plans as $plan)
                @php
                    $href = $plan['slug'] === 'upgrade-pro'
                        ? $plan['href']
                        : ($signedIn ? route('admin.support.create', ['service' => $plan['slug']]) : route('admin.support.index'));
                    $external = $plan['slug'] === 'upgrade-pro';
                    $tone = match ($plan['slug']) {
                        'upgrade-pro' => 'border-[#e0b84a] bg-gradient-to-b from-[#fff6dc] to-white shadow-[0_0_0_1px_rgba(245,185,66,0.35)]',
                        'managed-setup' => 'border-[#7dcdc0] bg-gradient-to-b from-[#e7f8f5] to-white',
                        'custom-quote' => 'border-[#9eb0d4] bg-gradient-to-b from-[#eaf0fb] to-white',
                        default => 'border-mgv-line bg-white',
                    };
                    $actionClass = match ($plan['slug']) {
                        'upgrade-pro' => 'text-[#9a6700]',
                        'managed-setup' => 'text-[#0c8575]',
                        'custom-quote' => 'text-[#002970]',
                        default => 'text-mgv-accent',
                    };
                @endphp
                @if ($plan['slug'] === 'upgrade-pro' && $isPro)
                    <div class="flex items-start gap-3 rounded-xl border p-4 {{ $tone }}">
                        <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#f5b942] text-sm font-bold text-[#3b2a05]">P</span>
                        <div class="min-w-0 flex-1">
                            <div class="font-semibold text-mgv-ink">{{ $plan['name'] }}</div>
                            <div class="text-sm text-mgv-muted">Pro is already active on this site.</div>
                        </div>
                        <a href="{{ route('admin.license.index') }}" class="text-sm font-semibold {{ $actionClass }}">View license</a>
                    </div>
                @else
                    <a href="{{ $href }}" @if ($external) target="_blank" rel="noopener noreferrer" @endif class="mgv-support-service--{{ $plan['slug'] === 'upgrade-pro' ? 'upgrade' : ($plan['slug'] === 'managed-setup' ? 'setup' : 'quote') }} flex items-start gap-3 rounded-xl border p-4 {{ $tone }}">
                        <span @class([
                            'inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-sm font-bold',
                            'bg-[#f5b942] text-[#3b2a05]' => $plan['slug'] === 'upgrade-pro',
                            'bg-[#0f9d8a] text-white' => $plan['slug'] === 'managed-setup',
                            'bg-[#002970] text-white' => $plan['slug'] === 'custom-quote',
                        ])>{{ strtoupper(substr($plan['action'], 0, 1)) }}</span>
                        <div class="min-w-0 flex-1">
                            <div class="font-semibold text-mgv-ink">{{ $plan['name'] }}</div>
                            <div class="text-sm text-mgv-muted">{{ $plan['summary'] }}</div>
                        </div>
                        <span class="text-sm font-semibold {{ $actionClass }}">{{ $plan['action'] }}</span>
                    </a>
                @endif
            @endforeach
        </div>
    </x-admin.card>

    <x-admin.card title="Different service requests">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <p class="text-sm text-mgv-muted">Choose a service to start a ticket. Our team will reply on that ticket.</p>
            <a href="{{ $vendor['services_url'] }}" target="_blank" rel="noopener noreferrer" class="text-sm font-semibold text-mgv-accent">View on website</a>
        </div>
        <div class="grid gap-3">
            @foreach ($services as $item)
                @continue(in_array($item['slug'], ['managed-setup', 'custom-quote'], true))
                <a href="{{ $signedIn ? route('admin.support.create', ['service' => $item['slug']]) : route('admin.support.index') }}" class="flex items-start gap-3 rounded-xl border border-mgv-line bg-white p-4 hover:border-mgv-accent">
                    <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-mgv-accent-soft text-sm font-bold text-mgv-accent">{{ strtoupper(substr($item['name'], 0, 1)) }}</span>
                    <div class="min-w-0 flex-1">
                        <div class="font-semibold text-mgv-ink">{{ $item['name'] }}</div>
                        <div class="text-sm text-mgv-muted">{{ $item['summary'] }}</div>
                    </div>
                    <span class="text-sm font-semibold text-mgv-accent">Request</span>
                </a>
            @endforeach
        </div>
    </x-admin.card>
@endsection
