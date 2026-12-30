@extends('layouts.admin')

@section('title', $ticket['subject'] ?? 'Ticket')
@section('page_title', 'Support')

@section('content')
    <x-admin.page-header
        :title="$ticket['subject'] ?? 'Ticket'"
        :description="$ticket['reference'] ?? ''"
    />

    @if (session('error'))
        <x-admin.alert type="error">{{ session('error') }}</x-admin.alert>
    @endif

    <div class="mb-4">
        <a href="{{ route('admin.support.index') }}" class="text-sm font-medium text-mgv-accent">Back to tickets</a>
        <span class="ml-3 text-sm text-mgv-muted">{{ str_replace('_', ' ', (string) ($ticket['status'] ?? 'open')) }}</span>
    </div>

    <x-admin.card title="Conversation">
        @php $messages = is_array($ticket['messages'] ?? null) ? $ticket['messages'] : []; @endphp
        @forelse ($messages as $message)
            <article class="border-b border-mgv-line py-3 last:border-0">
                <div class="text-sm font-semibold">
                    @if (filled($message['author_name'] ?? null) && ! \App\Services\MgOne\VendorOfferCatalog::isVendorName($message['author_name']))
                        {{ $message['author_name'] }}
                    @else
                        <x-vendor-logo size="sm" />
                    @endif
                </div>
                <div class="mt-1 whitespace-pre-wrap text-sm text-mgv-ink">{{ $message['body'] ?? '' }}</div>
            </article>
        @empty
            <p class="whitespace-pre-wrap text-sm">{{ $ticket['body'] ?? '' }}</p>
        @endforelse
    </x-admin.card>

    @if (($ticket['status'] ?? '') !== 'closed')
        <x-admin.card title="Reply" class="mt-4">
            <form method="post" action="{{ route('admin.support.reply', $ticket['id']) }}">
                @csrf
                <div class="mb-4">
                    <label class="admin-label" for="body">Your reply</label>
                    <textarea id="body" name="body" rows="4" class="admin-input" required minlength="2">{{ old('body') }}</textarea>
                </div>
                <x-admin.button type="submit">Send reply</x-admin.button>
            </form>
        </x-admin.card>
    @endif
@endsection
