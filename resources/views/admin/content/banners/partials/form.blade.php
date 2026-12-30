@php $banner = $banner ?? null; @endphp

<x-admin.input label="Internal name" name="name" :value="old('name', $banner->name ?? '')" required />
<x-admin.input label="Title" name="title" :value="old('title', $banner->title ?? '')" />
<div class="mb-4">
    <label class="admin-label" for="subtitle">Subtitle</label>
    <textarea id="subtitle" name="subtitle" rows="2" class="admin-input">{{ old('subtitle', $banner->subtitle ?? '') }}</textarea>
</div>

<div class="mb-4">
    <label class="admin-label" for="image">Image</label>
    @if ($banner?->image_path)
        <div class="mb-2 flex items-center gap-3">
            <img src="{{ $banner->imageUrl() }}" alt="" class="h-16 w-auto rounded border border-mgv-line bg-white object-cover">
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remove_image" value="1"> Remove image</label>
        </div>
    @endif
    <input id="image" type="file" name="image" accept="image/*" class="admin-input">
</div>

<div class="grid gap-4 sm:grid-cols-2">
    <x-admin.input label="Link URL" name="link_url" :value="old('link_url', $banner->link_url ?? '')" placeholder="/products or https://..." />
    <x-admin.input label="Link label" name="link_label" :value="old('link_label', $banner->link_label ?? '')" />
</div>

<div class="grid gap-4 sm:grid-cols-3">
    <x-admin.input label="Sort order" name="sort_order" type="number" :value="old('sort_order', $banner->sort_order ?? 0)" min="0" />
    <x-admin.input label="Starts at" name="starts_at" type="datetime-local" :value="old('starts_at', optional($banner?->starts_at)->format('Y-m-d\\TH:i'))" />
    <x-admin.input label="Ends at" name="ends_at" type="datetime-local" :value="old('ends_at', optional($banner?->ends_at)->format('Y-m-d\\TH:i'))" />
</div>

<label class="mb-4 flex items-center gap-2 text-sm">
    <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $banner->is_published ?? false))>
    Published
</label>
