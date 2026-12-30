@extends('layouts.admin')

@section('title', 'Support')
@section('page_title', 'Support')

@section('content')
    <x-admin.page-header title="Support" description="Create tickets and follow their progress with your support account.">
        <x-slot:actions>
            <a href="{{ route('admin.support.create') }}" class="admin-btn-primary">New ticket</a>
        </x-slot:actions>
    </x-admin.page-header>

    @if (session('error'))
        <x-admin.alert type="error">{{ session('error') }}</x-admin.alert>
    @endif

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3 admin-card p-4">
        <div class="flex items-center gap-3">
            <x-vendor-logo />
            <div>
                <div class="text-xs uppercase tracking-wide text-mgv-muted">Signed in as</div>
                <div class="font-semibold text-mgv-ink">{{ $account['name'] }}</div>
                @if (! empty($account['email']))
                    <div class="text-sm text-mgv-muted">{{ $account['email'] }}</div>
                @endif
            </div>
        </div>
        <form method="post" action="{{ route('admin.support.logout') }}">
            @csrf
            <button type="submit" class="admin-btn-secondary">Sign out</button>
        </form>
    </div>

    @if ($loadError)
        <x-admin.alert type="error">{{ $loadError }}</x-admin.alert>
    @endif

    <x-admin.card title="Your tickets">
        @forelse ($tickets as $ticket)
            <a href="{{ route('admin.support.show', $ticket['id'] ?? '') }}" class="flex items-center justify-between gap-3 border-b border-mgv-line py-3 last:border-0">
                <div>
                    <div class="font-semibold text-mgv-ink">{{ $ticket['subject'] ?? 'Ticket' }}</div>
                    <div class="text-xs text-mgv-muted">{{ $ticket['reference'] ?? ($ticket['id'] ?? '') }}</div>
                </div>
                <span class="text-sm text-mgv-muted">{{ str_replace('_', ' ', (string) ($ticket['status'] ?? 'open')) }}</span>
            </a>
        @empty
            <p class="text-sm text-mgv-muted">No tickets yet. Create one to get help for this store.</p>
        @endforelse
    </x-admin.card>
@endsection
