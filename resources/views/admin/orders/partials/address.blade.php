@if ($lines === [])
    <p class="text-mgv-muted">{{ $empty }}</p>
@else
    <address class="not-italic leading-6">
        @foreach ($lines as $line)
            <div>{{ $line }}</div>
        @endforeach
    </address>
@endif
