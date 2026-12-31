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
            @if ($availableUpdate !== null)
                <form method="post" action="{{ route('admin.updates.install') }}" onsubmit="return confirm('Update this store now? A backup is saved first.');">
                    @csrf
                    <button type="submit" class="admin-btn-primary">Update now</button>
                </form>
            @endif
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
            <p class="mt-2 text-sm text-mgv-ink">MGV Commerce <strong>{{ $availableUpdate['version'] }}</strong> is ready to install.</p>
            @if ($availableUpdate['notes'] !== '')
                <p class="mt-3 text-sm text-mgv-muted">{{ $availableUpdate['notes'] }}</p>
            @endif
            <p class="mt-3 text-sm text-mgv-muted">Update now saves a backup, installs {{ $availableUpdate['version'] }}, and runs the database updates. If the update does not finish, the backup is restored.</p>
            <p class="mt-2 text-sm text-mgv-muted">Your settings and uploaded files stay in place. The update can take a few minutes. Leave this page open until it finishes.</p>
            <div class="mt-4">
                <form method="post" action="{{ route('admin.updates.install') }}" onsubmit="return confirm('Update this store now? A backup is saved first.');">
                    @csrf
                    <button type="submit" class="admin-btn-primary">Update now</button>
                </form>
            </div>
        @endif
    </x-admin.card>
@endsection
