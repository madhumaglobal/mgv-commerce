@extends('layouts.admin')

@section('title', 'Support')
@section('page_title', 'Support')

@section('content')
    <x-admin.page-header
        title="Support"
        description="Sign in with your support account to create tickets and follow their progress."
    />

    @if (session('error'))
        <x-admin.alert type="error">{{ session('error') }}</x-admin.alert>
    @endif

    <x-admin.card title="Support account">
        <x-slot:icon><x-vendor-logo /></x-slot:icon>
        <p class="mb-4 text-sm text-mgv-muted">
            Tickets belong to your support account. The store keeps working if support is unavailable.
            Sign in on the website, then create a ticket from that account.
        </p>
        <div class="flex flex-wrap gap-2">
            <a class="admin-btn-primary" href="{{ $vendor['login_url'] }}" target="_blank" rel="noopener noreferrer">Sign in to support</a>
            <a class="admin-btn-secondary" href="{{ $vendor['tickets_url'] }}" target="_blank" rel="noopener noreferrer">Open my tickets</a>
        </div>
    </x-admin.card>
@endsection
