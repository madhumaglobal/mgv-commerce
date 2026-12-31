@extends('layouts.admin')

@section('title', 'Store settings')
@section('page_title', 'Store settings')

@section('content')
    <x-admin.page-header
        title="Store settings"
        description="Configure the single active store for MGV Commerce v0.6.0. Architecture remains multi-store ready."
    />

    <div class="grid gap-6 lg:grid-cols-[240px_minmax(0,1fr)]">
        <aside class="admin-card p-3 h-fit">
            <nav class="space-y-1">
                @foreach ($sections as $item)
                    <a
                        href="{{ route('admin.store.settings.edit', $item['key']) }}"
                        @class([
                            'block rounded-lg px-3 py-2 text-sm font-medium',
                            'bg-mgv-accent/10 text-mgv-accent' => $section === $item['key'],
                            'text-slate-600 hover:bg-slate-50' => $section !== $item['key'],
                        ])
                    >
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </nav>
        </aside>

        <div>
            @include('admin.store.settings.partials.'.$section)
        </div>
    </div>
@endsection
