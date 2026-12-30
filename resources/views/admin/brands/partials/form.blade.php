@php $brand = $brand ?? null; @endphp

<x-admin.input label="Name" name="name" :value="old('name', $brand->name ?? '')" required />
<x-admin.input label="Slug" name="slug" :value="old('slug', $brand->slug ?? '')" placeholder="Auto-generated if empty" />

<div class="mb-4">
    <label class="admin-label" for="description">Description</label>
    <textarea id="description" name="description" rows="4" class="admin-input">{{ old('description', $brand->description ?? '') }}</textarea>
</div>

<div class="mb-4">
    <label class="admin-label" for="image">Image</label>
    @if ($brand?->image_path)
        <div class="mb-2 flex items-center gap-3">
            <img src="{{ $brand->imageUrl() }}" alt="" class="h-12 w-auto rounded border border-mgv-line bg-white p-1">
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remove_image" value="1"> Remove image</label>
        </div>
    @endif
    <input id="image" type="file" name="image" accept="image/*" class="admin-input">
</div>

<div class="grid gap-4 sm:grid-cols-2">
    <x-admin.input label="Sort order" name="sort_order" type="number" :value="old('sort_order', $brand->sort_order ?? 0)" min="0" />
    <label class="mb-4 flex items-center gap-2 self-end text-sm">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $brand->is_active ?? true))>
        Active
    </label>
</div>

<h3 class="mb-3 mt-6 text-sm font-semibold text-mgv-ink">SEO metadata</h3>
<x-admin.input label="Meta title" name="meta_title" :value="old('meta_title', $brand->meta_title ?? '')" />
<div class="mb-4">
    <label class="admin-label" for="meta_description">Meta description</label>
    <textarea id="meta_description" name="meta_description" rows="2" class="admin-input">{{ old('meta_description', $brand->meta_description ?? '') }}</textarea>
</div>
<x-admin.input label="Meta keywords" name="meta_keywords" :value="old('meta_keywords', $brand->meta_keywords ?? '')" />
