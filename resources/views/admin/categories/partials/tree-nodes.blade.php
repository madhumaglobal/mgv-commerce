@foreach ($nodes as $node)
    <tr>
        <td>
            <div class="font-medium" style="padding-left: {{ $node['depth'] * 1.25 }}rem">
                {{ $node['name'] }}
            </div>
            <div class="text-xs text-mgv-muted" style="padding-left: {{ $node['depth'] * 1.25 }}rem">/{{ $node['slug'] }}</div>
        </td>
        <td>{{ $node['sort_order'] }}</td>
        <td>
            <x-admin.badge :tone="$node['is_active'] ? 'success' : 'neutral'">
                {{ $node['is_active'] ? 'Active' : 'Inactive' }}
            </x-admin.badge>
        </td>
        <td class="text-right space-x-2">
            @can('categories.manage')
                <x-admin.button variant="secondary" href="{{ route('admin.categories.edit', $node['id']) }}">Edit</x-admin.button>
            @endcan
        </td>
    </tr>
    @if (! empty($node['children']))
        @include('admin.categories.partials.tree-nodes', ['nodes' => $node['children']])
    @endif
@endforeach
