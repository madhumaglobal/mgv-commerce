@extends('layouts.admin')

@section('title', 'Appearance')
@section('page_title', 'Appearance')

@php
    $design = \App\Core\Themes\StoreAppearance::class;
    $select = function (string $name, string $label) use ($appearance, $design): array {
        return ['name' => $name, 'label' => $label, 'options' => $design::CHOICES[$name], 'value' => $appearance[$name]];
    };
    $toggles = fn (string $name, string $label): array => ['name' => $name, 'label' => $label, 'value' => $appearance[$name]];
    $tabs = ['style' => 'Style', 'header' => 'Header', 'footer' => 'Footer', 'catalog' => 'Catalog'];
@endphp

@section('content')
    <x-admin.page-header title="Website appearance" description="Change how the public website looks. The preview updates as you edit.">
        <x-slot:actions>
            <form method="post" action="{{ route('admin.themes.appearance.reset') }}" onsubmit="return confirm('Reset all appearance settings to the default design?')">
                @csrf @method('DELETE')
                <x-admin.button type="submit" variant="secondary">Reset to default</x-admin.button>
            </form>
            <x-admin.button type="submit" form="appearance-form">Save appearance</x-admin.button>
        </x-slot:actions>
    </x-admin.page-header>

    @if ($usesCustomTheme)
        <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            Appearance settings apply fully to the MGV Default theme. Other themes may ignore some or all of them.
        </div>
    @endif

    <div class="grid items-start gap-4 xl:grid-cols-[minmax(0,26rem)_minmax(0,1fr)]" data-appearance data-presets="{{ json_encode($presets) }}" data-preview-url="{{ route('admin.themes.appearance.preview') }}">
        <div class="admin-card min-w-0">
            <div class="flex gap-1 overflow-x-auto border-b border-mgv-line px-3 py-2" role="tablist" aria-label="Appearance sections">
                @foreach ($tabs as $key => $label)
                    <button type="button" role="tab" class="rounded-lg px-3 py-1.5 text-sm font-medium text-mgv-muted aria-selected:bg-mgv-ink aria-selected:text-white" data-appearance-tab="{{ $key }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}">{{ $label }}</button>
                @endforeach
            </div>

            <form id="appearance-form" method="post" action="{{ route('admin.themes.appearance.update') }}" class="p-5" data-loading data-appearance-form>
                @csrf @method('PUT')

                <div role="tabpanel" data-appearance-panel="style" class="flex flex-col gap-5">
                    <div>
                        <div class="admin-label">Color presets</div>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($presets as $key => $preset)
                                <button type="button" class="inline-flex items-center gap-2 rounded-lg border border-mgv-line px-2.5 py-1.5 text-sm hover:border-mgv-ink" data-appearance-preset="{{ $key }}">
                                    <span class="size-3.5 rounded-full" style="background: {{ $preset['light']['primary'] }}"></span>
                                    @if (isset($preset['icon']))
                                        <img src="{{ asset($preset['icon']) }}" alt="{{ $preset['label'] }}" class="size-5 object-contain" width="128" height="128">
                                    @else
                                        {{ $preset['label'] }}
                                    @endif
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        @include('admin.themes.partials.select', $select('color_mode', 'Color mode'))
                        <p class="-mt-2 text-sm text-mgv-muted">Visitor toggle adds a light and dark switch to the website header.</p>
                    </div>

                    <div>
                        <div class="mb-3 flex items-center justify-between gap-3">
                            <h2 class="text-sm font-semibold text-mgv-ink">Colors</h2>
                            <div class="flex gap-1">
                                @foreach (['light' => 'Light', 'dark' => 'Dark'] as $mode => $label)
                                    <button type="button" class="rounded-lg border border-mgv-line px-2.5 py-1 text-xs font-medium aria-pressed:border-mgv-ink aria-pressed:bg-mgv-ink aria-pressed:text-white" data-palette-tab="{{ $mode }}" aria-pressed="{{ $mode === 'light' ? 'true' : 'false' }}">{{ $label }}</button>
                                @endforeach
                            </div>
                        </div>
                        @foreach (['light', 'dark'] as $mode)
                            <fieldset @class(['grid grid-cols-1 gap-3 sm:grid-cols-2', 'hidden' => $mode !== 'light']) data-palette="{{ $mode }}">
                                <legend class="sr-only">{{ ucfirst($mode) }} mode colors</legend>
                                @foreach ($design::COLORS as $key => $label)
                                    <div data-color-field>
                                        <label class="admin-label" for="color-{{ $mode }}-{{ $key }}">{{ $label }}</label>
                                        <div class="flex items-center gap-2">
                                            <input type="color" value="{{ $appearance['colors'][$mode][$key] }}" class="h-9 w-10 shrink-0 cursor-pointer rounded border border-mgv-line bg-white p-0.5" aria-label="Pick {{ strtolower($label) }} color" data-color-picker>
                                            <input id="color-{{ $mode }}-{{ $key }}" type="text" name="colors[{{ $mode }}][{{ $key }}]" value="{{ old("colors.{$mode}.{$key}", $appearance['colors'][$mode][$key]) }}" maxlength="7" required class="admin-input min-w-0 font-mono text-sm" data-color-input>
                                        </div>
                                    </div>
                                @endforeach
                            </fieldset>
                        @endforeach
                    </div>

                    <div class="grid gap-x-3 sm:grid-cols-2">
                        @foreach (['heading_font' => 'Heading font', 'body_font' => 'Body font'] as $name => $label)
                            <x-admin.select :label="$label" :name="$name">
                                @foreach ($design::FONTS as $key => $font)
                                    <option value="{{ $key }}" @selected($appearance[$name] === $key)>{{ $font['label'] }}</option>
                                @endforeach
                            </x-admin.select>
                        @endforeach
                        @include('admin.themes.partials.select', $select('radius', 'Corners'))
                        @include('admin.themes.partials.select', $select('page_width', 'Page width'))
                    </div>
                </div>

                <div role="tabpanel" data-appearance-panel="header" class="hidden flex-col gap-5">
                    <div class="grid gap-x-3 sm:grid-cols-2">
                        @include('admin.themes.partials.select', $select('header_layout', 'Header layout'))
                        @include('admin.themes.partials.select', $select('search_style', 'Search'))
                        @include('admin.themes.partials.select', $select('logo_size', 'Logo size'))
                    </div>
                    <div class="flex flex-col gap-3">
                        @include('admin.themes.partials.toggle', $toggles('show_store_name', 'Show store name beside the logo'))
                        @include('admin.themes.partials.toggle', $toggles('sticky_header', 'Keep the header visible while scrolling'))
                        @include('admin.themes.partials.toggle', $toggles('categories_dropdown', 'Show a categories dropdown'))
                    </div>
                    <fieldset>
                        <legend class="mb-2 text-sm font-semibold text-mgv-ink">Navigation links</legend>
                        <p class="mb-3 text-sm text-mgv-muted">Add, rename, and reorder public header links on the website menu.</p>
                        @foreach ($appearance['nav_links'] as $key)
                            <input type="hidden" name="nav_links[]" value="{{ $key }}">
                        @endforeach
                        <a href="{{ route('admin.themes.menu', ['location' => 'header']) }}" class="text-sm font-semibold text-mgv-accent hover:underline">Edit website menu</a>
                    </fieldset>
                    <div>
                        <h2 class="mb-2 text-sm font-semibold text-mgv-ink">Announcement bar</h2>
                        <div class="mb-3">@include('admin.themes.partials.toggle', $toggles('announcement_enabled', 'Show an announcement above the header'))</div>
                        <x-admin.input label="Text" name="announcement_text" :value="$appearance['announcement_text']" maxlength="160" placeholder="Free delivery on orders over 500" />
                        <x-admin.input label="Link (optional)" name="announcement_link" :value="$appearance['announcement_link']" maxlength="500" placeholder="/products" />
                    </div>
                </div>

                <div role="tabpanel" data-appearance-panel="footer" class="hidden flex-col gap-5">
                    <div>
                        @include('admin.themes.partials.select', $select('footer_layout', 'Footer layout'))
                        <label class="admin-label" for="footer_description">Description</label>
                        <textarea id="footer_description" name="footer_description" rows="3" maxlength="500" class="admin-input" placeholder="Leave empty to use the store description">{{ old('footer_description', $appearance['footer_description']) }}</textarea>
                        @error('footer_description')<p class="mt-1 text-sm text-mgv-danger">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <x-admin.input label="Copyright text" name="footer_copyright" :value="$appearance['footer_copyright']" maxlength="200" placeholder="Leave empty to use the year and store name" />
                    </div>
                    <fieldset>
                        <legend class="mb-2 text-sm font-semibold text-mgv-ink">Columns</legend>
                        <div class="grid grid-cols-2 gap-2">
                            @foreach ($design::FOOTER_COLUMNS as $key => $label)
                                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="footer_columns[]" value="{{ $key }}" @checked(in_array($key, $appearance['footer_columns'], true))> {{ $label }}</label>
                            @endforeach
                        </div>
                    </fieldset>
                    <div class="flex flex-col gap-3">
                        @include('admin.themes.partials.toggle', $toggles('footer_show_contact', 'Show contact details and address'))
                        @include('admin.themes.partials.toggle', $toggles('footer_show_social', 'Show social media links'))
                    </div>
                    <fieldset>
                        <legend class="mb-2 text-sm font-semibold text-mgv-ink">Linked pages</legend>
                        <p class="mb-3 text-sm text-mgv-muted">Choose which pages and extra links appear in the footer menus.</p>
                        @foreach ($appearance['footer_pages'] as $slug)
                            <input type="hidden" name="footer_pages[]" value="{{ $slug }}">
                        @endforeach
                        <a href="{{ route('admin.themes.menu', ['location' => 'footer_pages']) }}" class="text-sm font-semibold text-mgv-accent hover:underline">Edit footer menus</a>
                    </fieldset>
                </div>

                <div role="tabpanel" data-appearance-panel="catalog" class="hidden">
                    @include('admin.themes.partials.select', $select('grid_columns', 'Products per row on desktop'))
                    @include('admin.themes.partials.select', $select('card_style', 'Product card style'))
                    @include('admin.themes.partials.select', $select('image_shape', 'Product image shape'))
                </div>
            </form>
        </div>

        <div class="admin-card min-w-0 xl:sticky xl:top-4">
            <div class="flex items-center justify-between gap-3 border-b border-mgv-line px-4 py-2">
                <div class="flex items-center gap-2">
                    <h2 class="text-sm font-semibold text-mgv-ink">Preview</h2>
                    <span class="text-xs text-mgv-muted" data-preview-status aria-live="polite"></span>
                </div>
                <div class="flex gap-1">
                    @foreach (['desktop' => 'Desktop', 'mobile' => 'Mobile'] as $key => $label)
                        <button type="button" class="rounded-lg border border-mgv-line px-2.5 py-1 text-xs font-medium aria-pressed:border-mgv-ink aria-pressed:bg-mgv-ink aria-pressed:text-white" data-preview-device="{{ $key }}" aria-pressed="{{ $key === 'desktop' ? 'true' : 'false' }}">{{ $label }}</button>
                    @endforeach
                </div>
            </div>
            <div class="relative h-[75vh] overflow-hidden bg-slate-100" data-preview-stage>
                <iframe title="Website appearance preview" class="absolute top-0 left-0 origin-top-left border-0 bg-white" sandbox="allow-same-origin allow-scripts" data-preview-frame></iframe>
            </div>
        </div>
    </div>
@endsection
