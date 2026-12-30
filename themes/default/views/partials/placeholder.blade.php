@php
    $initials = collect(preg_split('/\s+/u', trim((string) $name)))->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
@endphp
<div class="sf-placeholder" aria-hidden="true">
    <span class="sf-display flex size-14 items-center justify-center rounded-full bg-sf-panel text-base font-semibold tracking-wide shadow-sm sm:size-16 sm:text-lg">{{ $initials ?: '•' }}</span>
</div>
