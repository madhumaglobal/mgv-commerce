<div class="flex flex-wrap gap-2">
    @foreach ($socialLinks as $network => $url)
        <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" class="flex size-9 items-center justify-center rounded-full border border-current/20 transition hover:border-current/50 hover:bg-current/10" aria-label="{{ ['twitter' => 'X', 'youtube' => 'YouTube', 'linkedin' => 'LinkedIn'][$network] ?? ucfirst($network) }}">
            @include('theme::partials.icon', ['icon' => $network, 'size' => 'size-4'])
        </a>
    @endforeach
</div>
