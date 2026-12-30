@extends('layouts.admin')

@section('title', 'Extensions')
@section('page_title', 'Extensions')

@section('content')
    <x-admin.page-header
        title="Extensions"
        description="Installed packages live under extensions/{vendor}/{name}. Marketplace Apps are listed below."
    />

    @if ($errors->has('extension'))
        <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            {{ $errors->first('extension') }}
        </div>
    @endif

    <div class="mb-4 rounded-xl border border-dashed border-mgv-line bg-white px-4 py-3 text-sm text-mgv-muted">
        You can still add Composer path packages, then use Install / Activate here.
        Marketplace Apps below are loaded from the
        <a class="underline" href="{{ $storeBuyUrl }}" target="_blank" rel="noopener noreferrer">marketplace</a>.
    </div>

    <div class="mb-6 admin-card p-5">
        <div class="flex items-center gap-2">
            <x-vendor-logo />
            <h2 class="text-lg font-semibold text-slate-900">Marketplace Apps</h2>
        </div>
        @if ($catalog === null)
            <p class="mt-2 text-sm text-slate-600">The marketplace is unavailable right now. Installed extensions keep working.</p>
        @elseif ($catalog === [])
            <p class="mt-2 text-sm text-slate-600">No Apps are listed for MGV Commerce yet.</p>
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
                            @can('extensions.manage')
                                @if ($itemSlug !== '')
                                    <form method="post" action="{{ route('admin.extensions.catalog.install', $itemSlug) }}" class="flex flex-wrap items-center gap-2">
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

    <div class="grid gap-4">
        @forelse ($extensions as $item)
            @php
                $manifest = $item['manifest'];
                $validation = $item['validation'];
                $record = $item['record'];
            @endphp
            <article class="admin-card p-5">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-lg font-semibold text-slate-900">{{ $manifest->name }}</h2>
                            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600">{{ $manifest->id }}</span>
                            <span class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-medium text-indigo-700">{{ $manifest->type->label() }}</span>
                            @if ($item['active'])
                                <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">Active</span>
                            @elseif ($item['installed'])
                                <span class="rounded-full bg-sky-50 px-2.5 py-0.5 text-xs font-semibold text-sky-700">Installed</span>
                            @else
                                <span class="rounded-full bg-slate-50 px-2.5 py-0.5 text-xs font-semibold text-slate-600">Discovered</span>
                            @endif
                            @if (! $validation->compatible)
                                <span class="rounded-full bg-rose-50 px-2.5 py-0.5 text-xs font-semibold text-rose-700">Incompatible</span>
                            @endif
                            @unless ($validation->trusted)
                                <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-800">Untrusted</span>
                            @endunless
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
                            <div><dt class="font-medium text-slate-800">Requires MGV</dt><dd>{{ $manifest->requires['mgv'] ?? '—' }}</dd></div>
                            <div><dt class="font-medium text-slate-800">Package</dt><dd>{{ $manifest->packageName }}</dd></div>
                        </dl>
                        @if ($record?->last_error)
                            <p class="mt-3 text-sm text-rose-700">Last error: {{ $record->last_error }}</p>
                        @endif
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
                        @can('extensions.manage')
                            @if (! $item['installed'] && $validation->compatible && $validation->trusted)
                                <form method="post" action="{{ route('admin.extensions.install') }}">
                                    @csrf
                                    <input type="hidden" name="identifier" value="{{ $manifest->id }}">
                                    <button type="submit" class="admin-btn-primary">Install</button>
                                </form>
                            @endif
                            @if ($item['installed'] && ! $item['active'] && $validation->compatible)
                                <form method="post" action="{{ route('admin.extensions.activate') }}">
                                    @csrf
                                    <input type="hidden" name="identifier" value="{{ $manifest->id }}">
                                    <button type="submit" class="admin-btn-primary">Activate</button>
                                </form>
                            @endif
                            @if ($item['active'])
                                <form method="post" action="{{ route('admin.extensions.deactivate') }}">
                                    @csrf
                                    <input type="hidden" name="identifier" value="{{ $manifest->id }}">
                                    <button type="submit" class="admin-btn-secondary">Deactivate</button>
                                </form>
                            @endif
                            @if ($item['installed'] && ! $item['active'])
                                <form method="post" action="{{ route('admin.extensions.uninstall') }}" onsubmit="return confirm('Uninstall this extension and roll back its migrations?');">
                                    @csrf
                                    <input type="hidden" name="identifier" value="{{ $manifest->id }}">
                                    <button type="submit" class="admin-btn-secondary">Uninstall</button>
                                </form>
                            @endif
                        @endcan
                    </div>
                </div>
            </article>
        @empty
            <x-admin.empty-state
                title="No extensions discovered"
                description="Add a Composer path package under extensions/{vendor}/{name} with extension.json and type mgv-extension."
            />
        @endforelse
    </div>
@endsection
