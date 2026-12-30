@extends('theme::layouts.storefront')

@section('content')
    <div class="sf-container flex justify-center py-4 sm:py-10">
        <div class="w-full max-w-md">
            <div class="sf-card p-6 shadow-sm sm:p-8">
                <div class="mb-6 text-center">
                    <span class="mx-auto mb-4 flex size-12 items-center justify-center rounded-full bg-sf-accent-soft text-sf-accent">@include('theme::partials.icon', ['icon' => 'user'])</span>
                    @yield('auth')
                </div>
                @yield('auth-form')
            </div>
            @hasSection('auth-links')
                <div class="mt-5 text-center text-sm text-sf-muted">@yield('auth-links')</div>
            @endif
        </div>
    </div>
@endsection
