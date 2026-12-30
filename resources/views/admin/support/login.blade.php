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

    <div class="grid gap-6 lg:grid-cols-2">
        <x-admin.card title="Connect support account">
            <x-slot:icon><x-vendor-logo /></x-slot:icon>
            <p class="mb-4 text-sm text-mgv-muted">Tickets belong to your support account. After you sign in, you can open a ticket and follow its progress here.</p>
            <form method="post" action="{{ route('admin.support.connect') }}" class="mb-6">
                @csrf
                <button type="submit" class="admin-btn-primary">Connect support account</button>
            </form>
            <form method="post" action="{{ route('admin.support.login') }}">
                @csrf
                <x-admin.input label="Support account email" name="email" type="email" :value="old('email')" required />
                <x-admin.input label="Password" name="password" type="password" required />
                <x-admin.button type="submit">Sign in</x-admin.button>
            </form>
        </x-admin.card>
        <x-admin.card title="Need the website instead?">
            <p class="mb-4 text-sm text-mgv-muted">You can also open tickets from the customer workspace on the support website.</p>
            <a class="admin-btn-secondary" href="{{ $vendor['login_url'] }}" target="_blank" rel="noopener noreferrer">Open support website</a>
        </x-admin.card>
    </div>
@endsection
