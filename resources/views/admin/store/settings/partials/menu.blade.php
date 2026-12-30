<x-admin.card title="Menu" description="Choose which items appear in the left menu, and in what order. This applies to everyone in the store.">
    <p class="mb-4 text-sm text-mgv-muted">
        Hiding an item only tidies the menu. To stop someone opening a page, change their permissions under
        <a href="{{ route('admin.roles.index') }}" class="font-semibold text-mgv-accent hover:underline">Roles</a>.
    </p>

    <form method="post" action="{{ route('admin.store.settings.update', 'menu') }}" data-loading>
        @csrf @method('PUT')
        @foreach ($menuGroups as $group)
            <div class="mb-6">
                <h3 class="admin-label">{{ $group['label'] }}</h3>
                <ul class="divide-y divide-mgv-line rounded-lg border border-mgv-line" data-sortable>
                    @foreach ($group['items'] as $item)
                        <li class="flex items-center gap-3 px-4 py-2" data-sortable-item>
                            <input type="hidden" name="order[]" value="{{ $item['key'] }}">
                            <label class="flex flex-1 items-center gap-2 text-sm">
                                <input type="checkbox" name="visible[]" value="{{ $item['key'] }}" @checked($item['visible']) @disabled($item['locked'])>
                                <x-admin.nav-icon :name="$item['icon']" class="text-mgv-muted" />
                                {{ $item['label'] }}
                                @if ($item['locked'])
                                    <span class="text-xs text-mgv-muted">Always shown</span>
                                @endif
                            </label>
                            @if (count($group['items']) > 1)
                                <button type="button" class="admin-btn-ghost disabled:opacity-30" data-sortable-move="up" aria-label="Move {{ $item['label'] }} up">↑</button>
                                <button type="button" class="admin-btn-ghost disabled:opacity-30" data-sortable-move="down" aria-label="Move {{ $item['label'] }} down">↓</button>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
        @error('order')<p class="mb-4 text-sm text-mgv-danger">{{ $message }}</p>@enderror
        <x-admin.button type="submit">Save menu</x-admin.button>
    </form>

    @if ($data['admin_menu'] !== null)
        <form method="post" action="{{ route('admin.store.settings.update', 'menu') }}" class="mt-4 border-t border-mgv-line pt-4">
            @csrf @method('PUT')
            <input type="hidden" name="reset" value="1">
            <x-admin.button type="submit" variant="secondary">Reset to the recommended menu</x-admin.button>
        </form>
    @endif
</x-admin.card>
