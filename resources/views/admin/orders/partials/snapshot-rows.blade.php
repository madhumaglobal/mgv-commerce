@if ($rows === [])
    <p class="text-mgv-muted">{{ $empty }}</p>
@else
    <dl class="space-y-1">
        @foreach ($rows as $row)
            <div class="flex justify-between gap-4">
                <dt class="text-mgv-muted">{{ $row['label'] }}</dt>
                <dd class="text-right">{{ $row['value'] }}</dd>
            </div>
        @endforeach
    </dl>
@endif
