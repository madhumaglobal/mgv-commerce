<div class="mb-6 flex items-end justify-between gap-4 sm:mb-8">
    <h2 class="sf-section-title">{{ $title }}</h2>
    <a href="{{ $link }}" class="sf-link inline-flex shrink-0 items-center gap-1.5 text-sm">
        {{ $linkLabel }}
        @include('theme::partials.icon', ['icon' => 'arrow', 'size' => 'size-4'])
    </a>
</div>
