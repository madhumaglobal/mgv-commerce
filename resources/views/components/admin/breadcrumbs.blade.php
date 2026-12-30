@props(['items' => []])

@if (count($items))
    <nav aria-label="Breadcrumb" class="mb-4">
        <ol class="flex flex-wrap items-center gap-2 text-sm text-mgv-muted">
            <li>
                <a href="{{ route('admin.dashboard') }}" class="hover:text-mgv-ink">Admin</a>
            </li>
            @foreach ($items as $item)
                <li class="text-slate-300">/</li>
                <li @class(['font-medium text-mgv-ink' => $loop->last])>
                    @if (! $loop->last && ! empty($item['url']))
                        <a href="{{ $item['url'] }}" class="hover:text-mgv-ink">{{ $item['label'] }}</a>
                    @else
                        {{ $item['label'] }}
                    @endif
                </li>
            @endforeach
        </ol>
    </nav>
@endif
