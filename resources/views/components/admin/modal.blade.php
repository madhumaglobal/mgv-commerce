@props([
    'id',
    'title',
])

<div data-modal="{{ $id }}" class="fixed inset-0 z-50 hidden">
    <div class="absolute inset-0 bg-slate-900/40" data-modal-close></div>
    <div class="relative mx-auto mt-24 w-full max-w-lg px-4">
        <div class="admin-card overflow-hidden shadow-xl">
            <div class="flex items-center justify-between border-b border-mgv-line px-5 py-4">
                <h2 class="text-base font-semibold">{{ $title }}</h2>
                <button type="button" class="admin-btn-ghost" data-modal-close aria-label="Close">✕</button>
            </div>
            <div class="px-5 py-4">
                {{ $slot }}
            </div>
            @isset($footer)
                <div class="flex justify-end gap-2 border-t border-mgv-line px-5 py-4">
                    {{ $footer }}
                </div>
            @endisset
        </div>
    </div>
</div>
