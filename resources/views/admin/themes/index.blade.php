@extends('layouts.admin')

@section('title', 'Themes')
@section('page_title', 'Themes')

@section('content')
    <x-admin.page-header
        title="Storefront themes"
        description="Activate an independent presentation theme. Browse marketplace themes or manage the ones installed here."
    >
        @can('themes.manage')
            <x-slot:actions>
                <x-admin.button :href="route('admin.themes.appearance')">Appearance</x-admin.button>
                <x-admin.button :href="route('admin.themes.menu')" variant="secondary">Website menu</x-admin.button>
            </x-slot:actions>
        @endcan
    </x-admin.page-header>

    <div class="mb-6 admin-card p-5">
        <div class="flex items-center gap-2">
            <x-vendor-logo />
            <h2 class="text-lg font-semibold text-slate-900">Marketplace themes</h2>
        </div>
        @if ($catalog === null)
            <p class="mt-2 text-sm text-slate-600">The marketplace is unavailable right now. Installed themes keep working.</p>
        @elseif ($catalog === [])
            <p class="mt-2 text-sm text-slate-600">No themes are listed for MGV Commerce yet.</p>
        @else
            <ul class="mt-4 divide-y divide-slate-100">
                @foreach ($catalog as $item)
                    @php
                        $itemSlug = (string) ($item['slug'] ?? '');
                        $pricing = (string) ($item['pricing'] ?? 'free');
                    @endphp
                    <li class="flex flex-wrap items-start justify-between gap-3 py-3">
                        <div>
                            <p class="font-semibold text-slate-900">{{ $item['name'] ?? $itemSlug }}</p>
                            <p class="text-sm text-slate-600">{{ $pricing === 'premium' ? 'Premium' : 'Free' }}@if (! empty($item['version'])) · v{{ $item['version'] }}@endif</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            @if ($pricing === 'premium')
                                <a class="admin-btn-secondary" href="{{ $item['buy_url'] ?? $storeBuyUrl }}" target="_blank" rel="noopener noreferrer">Buy</a>
                            @endif
                            @can('themes.manage')
                                @if ($itemSlug !== '')
                                    <form method="post" action="{{ route('admin.themes.catalog.install', $itemSlug) }}" class="flex flex-wrap items-center gap-2">
                                        @csrf
                                        @if ($pricing === 'premium')
                                            <input type="text" name="license_key" class="rounded-lg border border-slate-200 px-2 py-1 text-sm" placeholder="License key" autocomplete="off">
                                        @endif
                                        <button type="submit" class="admin-btn-primary">Install</button>
                                    </form>
                                @endif
                            @endcan
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    @if ($errors->has('theme'))
        <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            {{ $errors->first('theme') }}
        </div>
    @endif

    <div class="grid gap-4">
        @forelse ($themes as $item)
            @php
                $manifest = $item['manifest'];
                $validation = $item['validation'];
            @endphp
            <article class="admin-card p-5">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-lg font-semibold text-slate-900">{{ $manifest->name }}</h2>
                            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600">{{ $manifest->id }}</span>
                            @if ($item['active'])
                                <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">Active</span>
                            @endif
                            @if ($item['fallback'])
                                <span class="rounded-full bg-sky-50 px-2.5 py-0.5 text-xs font-semibold text-sky-700">Fallback</span>
                            @endif
                            @if (! $validation->compatible)
                                <span class="rounded-full bg-rose-50 px-2.5 py-0.5 text-xs font-semibold text-rose-700">Incompatible</span>
                            @endif
                        </div>
                        <p class="mt-2 max-w-3xl text-sm text-slate-600">{{ $manifest->description ?: 'No description provided.' }}</p>
                        <dl class="mt-3 grid gap-2 text-sm text-slate-600 sm:grid-cols-2 lg:grid-cols-4">
                            <div><dt class="font-medium text-slate-800">Version</dt><dd>{{ $manifest->version }}</dd></div>
                            <div><dt class="font-medium text-slate-800">Author</dt><dd>
                                @if (\App\Services\MgOne\VendorOfferCatalog::isVendorName($manifest->author))
                                    <x-vendor-logo size="sm" class="mt-1" />
                                @else
                                    {{ $manifest->author ?: '—' }}
                                @endif
                            </dd></div>
                            <div><dt class="font-medium text-slate-800">Min core</dt><dd>{{ $manifest->minCoreVersion }}</dd></div>
                            <div><dt class="font-medium text-slate-800">Assets</dt><dd>{{ $manifest->usesVite() ? 'Vite' : 'Static' }}</dd></div>
                        </dl>
                        @if ($validation->errors !== [])
                            <ul class="mt-3 list-disc space-y-1 pl-5 text-sm text-rose-700">
                                @foreach ($validation->errors as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        @endif
                        @if ($validation->warnings !== [])
                            <ul class="mt-3 list-disc space-y-1 pl-5 text-sm text-amber-700">
                                @foreach ($validation->warnings as $warning)
                                    <li>{{ $warning }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>

                    <div class="flex flex-wrap gap-2">
                        @can('themes.manage')
                            @if (! $item['active'] && $validation->compatible)
                                <form method="post" action="{{ route('admin.themes.activate', $manifest->id) }}">
                                    @csrf
                                    <button type="submit" class="admin-btn-primary">Activate</button>
                                </form>
                            @endif
                            @if ($item['active'] && ! $item['fallback'])
                                <form method="post" action="{{ route('admin.themes.deactivate', $manifest->id) }}">
                                    @csrf
                                    <button type="submit" class="admin-btn-secondary">Deactivate</button>
                                </form>
                            @endif
                        @endcan
                    </div>
                </div>
            </article>
        @empty
            <div class="admin-card p-8 text-sm text-slate-600">No themes were discovered under the themes directory.</div>
        @endforelse
    </div>
@endsection
