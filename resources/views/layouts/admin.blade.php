<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin') — {{ config('mgv.name', 'MGV Commerce') }}</title>
    <script>
        try {
            if (localStorage.getItem('mgv.admin.sidebar.collapsed') === '1' && window.matchMedia('(min-width: 1024px)').matches) {
                document.documentElement.classList.add('admin-sidebar-collapsed');
            }
        } catch (error) {}
    </script>
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body class="admin-body">
@php
    $adminUser = auth('web')->user();
    $navigation = $adminUser
        ? app(\App\Core\Admin\Support\AdminNavigation::class)->for($adminUser)
        : [];
    try {
        $activeStoreName = app(\App\Modules\Store\Contracts\StoreSettingsContract::class)->current()->name;
    } catch (\Throwable) {
        $activeStoreName = config('mgv.store.name', 'MGV Store');
    }
    $appVersion = app(\App\Core\Version\ApplicationVersion::class)->current();
@endphp

<div class="admin-shell">
    <div data-admin-overlay class="fixed inset-0 z-30 hidden bg-slate-900/40 lg:hidden" data-admin-sidebar-close></div>

    <aside data-admin-sidebar class="admin-sidebar -translate-x-full lg:translate-x-0">
        <div class="admin-sidebar-brand flex items-center justify-between gap-3 border-b border-white/10 px-5 py-4">
            <div class="admin-sidebar-text min-w-0">
                <div class="truncate text-sm font-semibold text-white">{{ config('mgv.name', 'MGV Commerce') }}</div>
                <div class="truncate text-xs text-slate-400">Admin panel</div>
            </div>
            <button type="button" class="admin-sidebar-icon-btn hidden lg:inline-flex" data-admin-sidebar-collapse data-admin-sidebar-label="Minimize navigation" aria-expanded="true" aria-label="Minimize navigation">
                <x-admin.nav-icon name="collapse" class="admin-sidebar-collapse-icon" />
                <x-admin.nav-icon name="expand" class="admin-sidebar-expand-icon" />
            </button>
            <button type="button" class="admin-btn-ghost text-slate-300 lg:hidden" data-admin-sidebar-close aria-label="Close menu">✕</button>
        </div>

        <div class="admin-sidebar-store border-b border-white/10 px-4 py-4">
            <label class="admin-sidebar-text mb-1.5 text-[11px] font-semibold uppercase tracking-wide text-slate-500">Store</label>
            <div class="admin-sidebar-store-card rounded-lg border border-white/10 bg-white/5 px-3 py-2" data-admin-sidebar-label="{{ $activeStoreName }}" aria-label="{{ $activeStoreName }}">
                <x-admin.nav-icon name="store" class="admin-sidebar-store-icon" />
                <div class="admin-sidebar-text min-w-0">
                    <div class="truncate text-sm font-medium text-white">{{ $activeStoreName }}</div>
                    <div class="truncate text-xs text-slate-400">Single-store · multi-store reserved</div>
                </div>
            </div>
        </div>

        <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-4" aria-label="Admin">
            @foreach ($navigation as $group)
                <div>
                    <div class="admin-sidebar-text mb-2 px-3 text-[11px] font-semibold uppercase tracking-wide text-slate-500">{{ $group['label'] }}</div>
                    <div class="space-y-1">
                        @foreach ($group['items'] as $item)
                            @php
                                $isActive = ! empty($item['route']) && request()->routeIs($item['route'], $item['route'].'.*');
                                $soon = ! empty($item['soon']);
                            @endphp
                            @if ($soon)
                                <div class="admin-sidebar-link is-disabled" data-admin-sidebar-label="{{ $item['label'] }}" aria-label="{{ $item['label'] }}">
                                    <x-admin.nav-icon :name="$item['icon']" />
                                    <span class="admin-sidebar-text flex-1">{{ $item['label'] }}</span>
                                    <x-admin.badge tone="soon" class="admin-sidebar-text">Soon</x-admin.badge>
                                </div>
                            @else
                                <a href="{{ route($item['route'], $item['route_params'] ?? []) }}" data-admin-sidebar-label="{{ $item['label'] }}" aria-label="{{ $item['label'] }}" @class(['admin-sidebar-link', 'is-active' => $isActive])>
                                    <x-admin.nav-icon :name="$item['icon']" />
                                    <span class="admin-sidebar-text">{{ $item['label'] }}</span>
                                </a>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endforeach
        </nav>
    </aside>

    <div class="admin-main">
        <header class="admin-topbar">
            <div class="flex items-center gap-3">
                <button type="button" class="admin-btn-secondary lg:hidden" data-admin-sidebar-open aria-label="Open menu">
                    <x-admin.nav-icon name="menu" />
                    Menu
                </button>
                <button type="button" class="admin-sidebar-expand-topbar admin-btn-secondary" data-admin-sidebar-expand aria-label="Maximize navigation" title="Maximize navigation">
                    <x-admin.nav-icon name="expand" />
                    Maximize
                </button>
                <div class="hidden items-center gap-2 sm:flex">
                    <x-vendor-logo size="sm" />
                    <div class="text-sm font-semibold text-mgv-ink">@yield('page_title', 'Dashboard')</div>
                </div>
            </div>

            <div class="flex items-center gap-2 sm:gap-3">
                <a href="{{ route('storefront.home') }}" target="_blank" rel="noopener noreferrer" class="admin-btn-secondary" aria-label="View site">
                    <x-admin.nav-icon name="external" />
                    <span class="hidden sm:inline">View site</span>
                </a>
                <div class="relative" data-dropdown>
                    <button type="button" class="admin-btn-secondary" data-dropdown-trigger aria-label="Notifications">
                        Notifications
                        <span class="admin-badge-neutral">0</span>
                    </button>
                    <div data-dropdown-menu class="absolute right-0 z-20 mt-2 hidden w-72 rounded-xl border border-mgv-line bg-white p-3 shadow-lg">
                        <p class="text-sm font-semibold text-mgv-ink">Notifications</p>
                        <p class="mt-2 text-sm text-mgv-muted">No notifications yet. Order and inventory alerts will appear here when those modules are live.</p>
                    </div>
                </div>

                <div class="relative" data-dropdown>
                    <button type="button" class="admin-btn-secondary" data-dropdown-trigger>
                        <span class="max-w-[9rem] truncate">{{ $adminUser?->name }}</span>
                    </button>
                    <div data-dropdown-menu class="absolute right-0 z-20 mt-2 hidden w-56 rounded-xl border border-mgv-line bg-white p-2 shadow-lg">
                        <div class="border-b border-mgv-line px-3 py-2">
                            <div class="truncate text-sm font-semibold">{{ $adminUser?->name }}</div>
                            <div class="truncate text-xs text-mgv-muted">{{ $adminUser?->email }}</div>
                        </div>
                        <a href="{{ route('admin.profile.edit') }}" class="mt-1 block rounded-lg px-3 py-2 text-sm hover:bg-slate-50">Profile</a>
                        @can('roles.view')
                            <a href="{{ route('admin.roles.index') }}" class="block rounded-lg px-3 py-2 text-sm hover:bg-slate-50">Roles</a>
                        @endcan
                        <form method="post" action="{{ route('admin.logout') }}" class="border-t border-mgv-line pt-1">
                            @csrf
                            <button type="submit" class="block w-full rounded-lg px-3 py-2 text-left text-sm text-mgv-danger hover:bg-red-50">Log out</button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main class="admin-content">
            @include('admin.partials.update-banner')
            @include('admin.partials.pro-banner')

            @isset($breadcrumbs)
                <x-admin.breadcrumbs :items="$breadcrumbs" />
            @endisset

            @if (session('status'))
                <x-admin.alert type="success">{{ session('status') }}</x-admin.alert>
            @endif

            @if (session('error'))
                <x-admin.alert type="error">{{ session('error') }}</x-admin.alert>
            @endif

            @if ($errors->any())
                <x-admin.alert type="error">
                    <ul class="list-disc space-y-1 pl-4">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </x-admin.alert>
            @endif

            @yield('content')
        </main>
        <footer class="flex flex-wrap items-center justify-between gap-2 border-t border-mgv-line px-4 py-3 text-sm text-mgv-muted lg:px-6">
            <span>
                Build with
                <a href="{{ app(\App\Services\MgOne\VendorOfferCatalog::class)->vendor()['product_url'] }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-mgv-ink hover:underline">MGV Commerce</a>
            </span>
            <span class="text-xs font-medium">Version {{ $appVersion }}</span>
        </footer>
    </div>
</div>
<div data-admin-sidebar-tooltip class="admin-sidebar-tooltip hidden" role="tooltip"></div>
</body>
</html>
