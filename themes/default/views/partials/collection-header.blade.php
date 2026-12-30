<div class="mb-6 flex items-center gap-4 rounded-sf-lg bg-sf-subtle p-5 sm:gap-6 sm:p-7">
    <div class="hidden size-20 shrink-0 overflow-hidden rounded-sf-lg border border-sf-line bg-sf-panel sm:block sm:size-24">
        @if ($image)
            <img src="{{ $image }}" alt="" class="size-full object-cover">
        @else
            @include('theme::partials.placeholder', ['name' => $title])
        @endif
    </div>
    <div class="min-w-0">
        <h1 class="sf-page-title">{{ $title }}</h1>
        @if ($summary)
            <p class="mt-2 max-w-3xl text-sf-muted">{{ $summary }}</p>
        @endif
    </div>
</div>
