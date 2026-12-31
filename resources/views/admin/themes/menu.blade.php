@extends('layouts.admin')

@section('title', 'Website menu')
@section('page_title', 'Website menu')

@section('content')
    <x-admin.page-header title="Website menu" description="Choose the links visitors see on the public website. You can rename, reorder, hide, or add pages and custom links.">
        <x-slot:actions>
            <x-admin.button :href="route('storefront.home')" variant="secondary" target="_blank">View site</x-admin.button>
            <x-admin.button type="submit" form="storefront-menu-form">Save menu</x-admin.button>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="mb-4 flex flex-wrap gap-2">
        @foreach ($locations as $key => $label)
            <a href="{{ route('admin.themes.menu', ['location' => $key]) }}" @class(['rounded-lg border px-3 py-1.5 text-sm font-medium', 'border-mgv-ink bg-mgv-ink text-white' => $location === $key, 'border-mgv-line text-mgv-muted hover:border-mgv-ink' => $location !== $key])>{{ $label }}</a>
        @endforeach
    </div>

    <x-admin.card :title="$locations[$location]" description="Drag is not required. Use the arrows to change the order, then save.">
        <form id="storefront-menu-form" method="post" action="{{ route('admin.themes.menu.update') }}" data-loading data-storefront-menu>
            @csrf @method('PUT')
            <input type="hidden" name="location" value="{{ $location }}">

            @if ($items === [])
                <p class="mb-4 text-sm text-mgv-muted">This menu has no items yet. Add a link below.</p>
            @else
                <ul class="mb-6 divide-y divide-mgv-line rounded-lg border border-mgv-line" data-sortable>
                    @foreach ($items as $index => $item)
                        <li class="flex flex-col gap-3 px-4 py-3 lg:flex-row lg:items-center" data-sortable-item>
                            <input type="hidden" name="items[{{ $index }}][id]" value="{{ $item['id'] }}" data-menu-field="id">
                            <input type="hidden" name="items[{{ $index }}][type]" value="{{ $item['type'] }}" data-menu-field="type">
                            <input type="hidden" name="items[{{ $index }}][target]" value="{{ $item['target'] }}" data-menu-field="target">
                            <div class="min-w-0 flex-1">
                                <label class="admin-label" for="item-label-{{ $index }}">Label</label>
                                <input id="item-label-{{ $index }}" type="text" name="items[{{ $index }}][label]" value="{{ old("items.$index.label", $item['label'] !== '' ? $item['label'] : \App\Core\Themes\StorefrontMenu::defaultLabel($item, $pages, $categories, $brands)) }}" maxlength="80" class="admin-input" data-menu-field="label">
                                <p class="mt-1 text-xs text-mgv-muted">
                                    {{ \App\Core\Themes\StorefrontMenu::TYPES[$item['type']] }}
                                    ·
                                    @if ($item['type'] === 'custom')
                                        {{ $item['target'] }}
                                    @elseif ($item['type'] === 'route')
                                        {{ \App\Core\Themes\StorefrontMenu::ROUTES[$item['target']]['label'] ?? $item['target'] }}
                                    @elseif ($item['type'] === 'page')
                                        {{ $pages[$item['target']]->title ?? $item['target'] }}
                                    @elseif ($item['type'] === 'category')
                                        {{ $categories[$item['target']]->name ?? $item['target'] }}
                                    @else
                                        {{ $brands[$item['target']]->name ?? $item['target'] }}
                                    @endif
                                </p>
                                @error("items.$index.label")<p class="mt-1 text-sm text-mgv-danger">{{ $message }}</p>@enderror
                                @error("items.$index.target")<p class="mt-1 text-sm text-mgv-danger">{{ $message }}</p>@enderror
                            </div>
                            <div class="flex flex-wrap items-center gap-3 text-sm">
                                <label class="flex items-center gap-2">
                                    <input type="checkbox" name="items[{{ $index }}][visible]" value="1" @checked(old("items.$index.visible", $item['visible'])) data-menu-field="visible">
                                    Show
                                </label>
                                <label class="flex items-center gap-2">
                                    <input type="checkbox" name="items[{{ $index }}][new_tab]" value="1" @checked(old("items.$index.new_tab", $item['new_tab'])) data-menu-field="new_tab">
                                    New tab
                                </label>
                                <label class="flex items-center gap-2 text-mgv-danger">
                                    <input type="checkbox" name="items[{{ $index }}][remove]" value="1" @checked(old("items.$index.remove")) data-menu-field="remove">
                                    Remove
                                </label>
                                @if (count($items) > 1)
                                    <button type="button" class="admin-btn-ghost disabled:opacity-30" data-sortable-move="up" aria-label="Move {{ $item['label'] !== '' ? $item['label'] : 'item' }} up">↑</button>
                                    <button type="button" class="admin-btn-ghost disabled:opacity-30" data-sortable-move="down" aria-label="Move {{ $item['label'] !== '' ? $item['label'] : 'item' }} down">↓</button>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif

            @error('items')<p class="mb-4 text-sm text-mgv-danger">{{ $message }}</p>@enderror

            <div class="rounded-lg border border-mgv-line p-4">
                <h3 class="mb-3 text-sm font-semibold text-mgv-ink">Add a menu item</h3>
                <div class="grid gap-3 md:grid-cols-2">
                    <div>
                        <label class="admin-label" for="add_type">Type</label>
                        <select id="add_type" name="add_type" class="admin-input" data-menu-add-type>
                            <option value="">Choose a type</option>
                            @foreach (\App\Core\Themes\StorefrontMenu::TYPES as $key => $label)
                                <option value="{{ $key }}" @selected(old('add_type') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div data-menu-add-target="route" @class(['hidden' => old('add_type') !== 'route'])>
                        <label class="admin-label" for="add_route">Store page</label>
                        <select id="add_route" name="add_route" class="admin-input">
                            <option value="">Choose a page</option>
                            @foreach (\App\Core\Themes\StorefrontMenu::ROUTES as $key => $route)
                                <option value="{{ $key }}" @selected(old('add_route') === $key)>{{ $route['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div data-menu-add-target="page" @class(['hidden' => old('add_type') !== 'page'])>
                        <label class="admin-label" for="add_page">Content page</label>
                        <select id="add_page" name="add_page" class="admin-input">
                            <option value="">Choose a page</option>
                            @foreach ($pages as $page)
                                <option value="{{ $page->slug }}" @selected(old('add_page') === $page->slug)>{{ $page->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div data-menu-add-target="category" @class(['hidden' => old('add_type') !== 'category'])>
                        <label class="admin-label" for="add_category">Category</label>
                        <select id="add_category" name="add_category" class="admin-input">
                            <option value="">Choose a category</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->slug }}" @selected(old('add_category') === $category->slug)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div data-menu-add-target="brand" @class(['hidden' => old('add_type') !== 'brand'])>
                        <label class="admin-label" for="add_brand">Brand</label>
                        <select id="add_brand" name="add_brand" class="admin-input">
                            <option value="">Choose a brand</option>
                            @foreach ($brands as $brand)
                                <option value="{{ $brand->slug }}" @selected(old('add_brand') === $brand->slug)>{{ $brand->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div data-menu-add-target="custom" @class(['hidden' => old('add_type') !== 'custom'])>
                        <label class="admin-label" for="add_url">Link</label>
                        <input id="add_url" type="text" name="add_url" value="{{ old('add_url') }}" maxlength="500" class="admin-input" placeholder="/products or https://example.com">
                    </div>
                    <div>
                        <label class="admin-label" for="add_label">Label (optional)</label>
                        <input id="add_label" type="text" name="add_label" value="{{ old('add_label') }}" maxlength="80" class="admin-input" placeholder="Leave empty to use the page name">
                    </div>
                    <label class="flex items-center gap-2 self-end pb-2 text-sm">
                        <input type="checkbox" name="add_new_tab" value="1" @checked(old('add_new_tab'))>
                        Open in a new tab
                    </label>
                </div>
                @error('add_type')<p class="mt-2 text-sm text-mgv-danger">{{ $message }}</p>@enderror
                @error('add_target')<p class="mt-2 text-sm text-mgv-danger">{{ $message }}</p>@enderror
                @error('add_label')<p class="mt-2 text-sm text-mgv-danger">{{ $message }}</p>@enderror
            </div>
        </form>

        @if ($hasCustomMenu)
            <form method="post" action="{{ route('admin.themes.menu.update') }}" class="mt-4 border-t border-mgv-line pt-4" onsubmit="return confirm('Reset all website menus to the default links?')">
                @csrf @method('PUT')
                <input type="hidden" name="location" value="{{ $location }}">
                <input type="hidden" name="reset" value="1">
                <x-admin.button type="submit" variant="secondary">Reset to the default menu</x-admin.button>
            </form>
        @endif
    </x-admin.card>
@endsection
