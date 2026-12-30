@extends('theme::layouts.storefront')

@section('content')
    @php
        $accountUser = auth('customer')->user();
        $accountLinks = [
            ['customer.dashboard', 'customer.dashboard', 'Dashboard', 'home'],
            ['customer.orders.index', 'customer.orders.*', 'Orders', 'box'],
            ['customer.addresses.index', 'customer.addresses.*', 'Addresses', 'pin'],
            ['customer.profile.edit', 'customer.profile.*', 'Profile', 'user'],
        ];
    @endphp
    <div class="sf-container grid items-start gap-6 lg:grid-cols-[15rem_minmax(0,1fr)] lg:gap-10">
        <aside class="min-w-0 lg:sticky lg:top-28 lg:rounded-sf-lg lg:border lg:border-sf-line lg:bg-sf-panel lg:p-3">
            @if ($accountUser)
                <div class="mb-3 hidden items-center gap-3 border-b border-sf-line px-2 pt-1 pb-4 lg:flex">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-sf-accent-soft font-semibold text-sf-accent" aria-hidden="true">{{ mb_strtoupper(mb_substr($accountUser->name, 0, 1)) }}</span>
                    <span class="min-w-0">
                        <span class="block truncate text-sm font-semibold">{{ $accountUser->name }}</span>
                        <span class="block truncate text-xs text-sf-muted">{{ $accountUser->email }}</span>
                    </span>
                </div>
            @endif
            <nav class="-mx-4 flex gap-2 overflow-x-auto px-4 pb-1 text-sm font-medium lg:mx-0 lg:flex-col lg:gap-1 lg:overflow-visible lg:p-0" aria-label="Account">
                @foreach ($accountLinks as [$routeName, $pattern, $label, $menuIcon])
                    @php $current = request()->routeIs($pattern); @endphp
                    <a href="{{ route($routeName) }}" @class([
                        'flex shrink-0 items-center gap-2.5 rounded-sf border px-3.5 py-2.5 transition lg:border-transparent',
                        'border-sf-accent bg-sf-accent-soft text-sf-accent' => $current,
                        'border-sf-line text-sf-muted hover:bg-sf-subtle hover:text-sf-ink' => ! $current,
                    ]) @if ($current) aria-current="page" @endif>
                        @include('theme::partials.icon', ['icon' => $menuIcon, 'size' => 'size-4'])
                        {{ $label }}
                    </a>
                @endforeach
                <form method="post" action="{{ route('customer.logout') }}" class="shrink-0 lg:mt-2 lg:border-t lg:border-sf-line lg:pt-2">
                    @csrf
                    <button type="submit" class="flex w-full cursor-pointer items-center gap-2.5 rounded-sf border border-sf-line px-3.5 py-2.5 text-sf-muted transition hover:bg-sf-subtle hover:text-sf-ink lg:border-transparent">
                        @include('theme::partials.icon', ['icon' => 'logout', 'size' => 'size-4'])
                        Sign out
                    </button>
                </form>
            </nav>
        </aside>
        <div class="min-w-0">
            @yield('account')
        </div>
    </div>
@endsection
