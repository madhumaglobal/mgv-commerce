@extends('layouts.admin')

@section('title', 'Updates')
@section('page_title', 'Updates')

@section('content')
    <x-admin.page-header
        title="Updates"
        :description="$availableUpdate === null
            ? 'This store is running the latest release.'
            : 'MGV Commerce '.$availableUpdate['version'].' is available.'"
    >
        <x-slot:actions>
            <form method="post" action="{{ route('admin.updates.check') }}">
                @csrf
                <button type="submit" class="admin-btn-secondary">Check for updates</button>
            </form>
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.card title="MGV Commerce {{ $installedVersion }}">
        @if ($availableUpdate === null)
            <p class="text-sm text-mgv-ink">Version <strong>{{ $installedVersion }}</strong> is the latest known release.</p>
            <p class="mt-2 text-sm text-mgv-muted">A check runs once a day. Use Check for updates to look now.</p>
        @else
            <p class="text-sm text-mgv-ink">Currently installed: <strong>{{ $installedVersion }}</strong></p>
            <p class="mt-2 text-sm text-mgv-ink">A newer release, <strong>{{ $availableUpdate['version'] }}</strong>, is published on Madhuma Global.</p>
            @if ($availableUpdate['notes'] !== '')
                <p class="mt-3 text-sm text-mgv-muted">{{ $availableUpdate['notes'] }}</p>
            @endif
            <p class="mt-3 text-sm text-mgv-muted">Download the new release from the product page, replace the application files, then run the database updates.</p>
            <div class="mt-4">
                <a href="{{ $availableUpdate['url'] }}" target="_blank" rel="noopener noreferrer" class="admin-btn-primary">Open product page</a>
            </div>
        @endif
    </x-admin.card>
@endsection
