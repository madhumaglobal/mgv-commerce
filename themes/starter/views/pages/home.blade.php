@extends('theme::layouts.storefront')

@section('content')
    <section class="sf-hero sf-container overflow-hidden rounded-[2rem] border border-sf-line">
        <div class="flex flex-col justify-center px-6 py-16 sm:px-10 lg:px-14">
            <p class="text-sm font-semibold uppercase tracking-wider text-sf-accent">Starter theme</p>
            <h1 class="sf-display mt-3 text-4xl font-semibold tracking-tight sm:text-5xl lg:text-6xl">
                Welcome to {{ $storeName }}
            </h1>
            <p class="mt-4 max-w-xl text-base text-sf-muted sm:text-lg">
                This is the Starter theme hero. Product, cart, and checkout pages still render from the default theme fallback.
            </p>
            <div class="mt-8 flex flex-wrap gap-3">
                <x-theme::button :href="route('storefront.products.index')">Shop products</x-theme::button>
                <x-theme::button :href="route('storefront.categories.index')" variant="secondary">Browse categories</x-theme::button>
            </div>
        </div>
    </section>
@endsection