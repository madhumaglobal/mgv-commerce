<div class="flex flex-col gap-3 rounded-sf-lg border border-sf-line bg-sf-subtle p-4 sm:flex-row sm:items-center sm:justify-between {{ $promptClass ?? '' }}">
    <div class="flex items-center gap-3">
        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-sf-accent-soft text-sf-accent">
            @include('theme::partials.icon', ['icon' => 'store'])
        </span>
        <p class="text-sm font-medium">Available to buy at our store.</p>
    </div>
    <div class="flex flex-wrap gap-2">
        @if ($storePhoneHref)
            <a href="{{ $storePhoneHref }}" class="sf-btn min-h-10 flex-1 px-4 py-2 sm:flex-none">
                @include('theme::partials.icon', ['icon' => 'phone', 'size' => 'size-4'])
                Call store
            </a>
        @endif
        <a href="{{ route('storefront.contact') }}" class="{{ $storePhoneHref ? 'sf-btn-secondary' : 'sf-btn' }} min-h-10 flex-1 px-4 py-2 sm:flex-none">
            @include('theme::partials.icon', ['icon' => 'mail', 'size' => 'size-4'])
            Contact
        </a>
    </div>
</div>
