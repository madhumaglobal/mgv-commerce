@extends('layouts.admin')

@section('title', 'New ticket')
@section('page_title', 'New ticket')

@section('content')
    <x-admin.page-header title="New ticket" description="Describe the issue or the service you want. Progress stays on this Support page." />

    @if (session('error'))
        <x-admin.alert type="error">{{ session('error') }}</x-admin.alert>
    @endif

    <x-admin.card>
        <form method="post" action="{{ route('admin.support.store') }}">
            @csrf
            @if (! empty($service['slug']))
                <input type="hidden" name="service" value="{{ $service['slug'] }}">
            @endif
            <x-admin.input label="Subject" name="subject" :value="old('subject', $prefillSubject ?? '')" required />
            <div class="mb-4">
                <label class="admin-label" for="body">Message</label>
                <textarea id="body" name="body" rows="6" class="admin-input" required minlength="10">{{ old('body', $prefillBody ?? '') }}</textarea>
                @error('body')<p class="mt-1 text-sm text-mgv-danger">{{ $message }}</p>@enderror
            </div>
            <div class="flex gap-2">
                <x-admin.button type="submit">Create ticket</x-admin.button>
                <a href="{{ route('admin.support.index') }}" class="admin-btn-secondary">Cancel</a>
            </div>
        </form>
    </x-admin.card>
@endsection
