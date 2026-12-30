@php
    try {
        $isPro = app(\App\Services\MgOne\ProductProLicense::class)->isPro();
        $vendor = app(\App\Services\MgOne\VendorOfferCatalog::class)->vendor();
    } catch (\Throwable) {
        $isPro = false;
        $vendor = app(\App\Services\MgOne\VendorOfferCatalog::class)->vendor();
    }

    $dismissedToday = app(\App\Services\MgOne\ProBannerDismissal::class)->isDismissedForToday();
@endphp

@if (! $isPro && ! $dismissedToday && is_array($vendor))
    <div class="relative mb-6 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[#001d52] border-l-4 border-l-[#f5b942] bg-gradient-to-r from-[#002970] to-[#0b3d91] py-3 pl-4 pr-12 text-white shadow-sm" role="status">
        <div class="flex min-w-0 items-center gap-3">
            <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#f5b942] text-sm font-bold text-[#3b2a05]" aria-hidden="true">P</span>
            <div>
                <p class="m-0 text-sm font-bold tracking-tight text-white">Upgrade to Pro</p>
                <p class="mt-0.5 text-xs font-medium text-[#d7e3f7]">This site is on the free MGV Commerce edition. Core features stay available.</p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ $vendor['pro_url'] }}" target="_blank" rel="noopener noreferrer" class="mgv-pro-banner__upgrade inline-flex items-center rounded-lg bg-[#f5b942] px-3 py-1.5 text-sm font-semibold text-[#3b2a05] hover:bg-[#e0a62c]">Upgrade to Pro</a>
            <a href="{{ route('admin.support.create', ['service' => 'managed-setup']) }}" class="mgv-pro-banner__setup inline-flex items-center rounded-lg bg-[#0f9d8a] px-3 py-1.5 text-sm font-semibold text-white hover:bg-[#0c8575]">Request Setup</a>
            <a href="{{ route('admin.support.create', ['service' => 'custom-quote']) }}" class="mgv-pro-banner__quote inline-flex items-center rounded-lg bg-white px-3 py-1.5 text-sm font-semibold text-[#002970] hover:bg-[#e8eef8]">Request Quote</a>
            <a href="{{ route('admin.license.index') }}" class="mgv-pro-banner__license text-sm font-semibold text-white underline underline-offset-2 hover:text-[#f5b942]">I have a license</a>
        </div>
        <form method="post" action="{{ route('admin.pro-banner.dismiss') }}" class="absolute right-1.5 top-1.5 m-0">
            @csrf
            <button type="submit" class="mgv-pro-banner__dismiss inline-flex h-8 w-8 items-center justify-center rounded-lg text-lg leading-none text-white hover:bg-white/10" aria-label="Dismiss">
                <span aria-hidden="true">&times;</span>
            </button>
        </form>
    </div>
@endif
