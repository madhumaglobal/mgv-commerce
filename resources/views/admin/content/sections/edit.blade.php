@extends('layouts.admin')

@section('title', $section->name)
@section('page_title', $section->name)

@section('content')
    <x-admin.page-header :title="$section->name" :description="$section->type->label()" />

    <x-admin.card>
        <form method="post" action="{{ route('admin.content.sections.update', $section) }}" class="max-w-3xl space-y-4">
            @csrf
            @method('PUT')

            <x-admin.input label="Display name" name="name" :value="old('name', $section->name)" required />
            <x-admin.input label="Sort order" name="sort_order" type="number" :value="old('sort_order', $section->sort_order)" min="0" />
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="is_enabled" value="1" @checked(old('is_enabled', $section->is_enabled))>
                Enabled on homepage
            </label>

            @php $type = $section->type->value; @endphp

            @if (in_array($type, ['featured_categories', 'featured_products', 'latest_products', 'best_sellers', 'brand_showcase'], true))
                <x-admin.input label="Section title" name="config[title]" :value="old('config.title', $config['title'] ?? '')" />
                <x-admin.input label="Item limit" name="config[limit]" type="number" :value="old('config.limit', $config['limit'] ?? 8)" min="1" max="24" />
            @endif

            @if ($type === 'hero_banner')
                <x-admin.input label="Heading" name="config[heading]" :value="old('config.heading', $config['heading'] ?? '')" />
                <div>
                    <label class="admin-label" for="subheading">Subheading</label>
                    <textarea id="subheading" name="config[subheading]" rows="2" class="admin-input">{{ old('config.subheading', $config['subheading'] ?? '') }}</textarea>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-admin.input label="CTA label" name="config[cta_label]" :value="old('config.cta_label', $config['cta_label'] ?? '')" />
                    <x-admin.input label="CTA URL" name="config[cta_url]" :value="old('config.cta_url', $config['cta_url'] ?? '')" />
                </div>
                <div>
                    <label class="admin-label" for="banner_id">Optional banner media</label>
                    <select id="banner_id" name="config[banner_id]" class="admin-input">
                        <option value="">None</option>
                        @foreach ($banners as $banner)
                            <option value="{{ $banner->id }}" @selected(old('config.banner_id', $config['banner_id'] ?? null) === $banner->id)>{{ $banner->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            @if ($type === 'promotional_banner')
                <x-admin.input label="Optional title override" name="config[title]" :value="old('config.title', $config['title'] ?? '')" />
                <div>
                    <label class="admin-label" for="promo_banner_id">Banner</label>
                    <select id="promo_banner_id" name="config[banner_id]" class="admin-input">
                        <option value="">Select a published banner</option>
                        @foreach ($banners as $banner)
                            <option value="{{ $banner->id }}" @selected(old('config.banner_id', $config['banner_id'] ?? null) === $banner->id)>{{ $banner->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            @if ($type === 'custom_text')
                <x-admin.input label="Title" name="config[title]" :value="old('config.title', $config['title'] ?? '')" />
                <div>
                    <label class="admin-label" for="body">Body</label>
                    <textarea id="body" name="config[body]" rows="8" class="admin-input font-mono text-sm">{{ old('config.body', $config['body'] ?? '') }}</textarea>
                    <p class="mt-1 text-xs text-mgv-muted">HTML is sanitized before display.</p>
                </div>
            @endif

            <div class="flex gap-3 pt-2">
                <x-admin.button type="submit">Save section</x-admin.button>
                <x-admin.button variant="secondary" href="{{ route('admin.content.sections.index') }}">Back</x-admin.button>
            </div>
        </form>
    </x-admin.card>
@endsection
