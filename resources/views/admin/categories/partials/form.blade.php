@php
    $category = $category ?? null;
@endphp

<x-admin.input label="Name" name="name" :value="old('name', $category->name ?? '')" required />
<x-admin.input label="Slug" name="slug" :value="old('slug', $category->slug ?? '')" placeholder="Auto-generated if empty" />

<x-admin.select label="Parent category" name="parent_id">
    <option value="">— Root category —</option>
    @foreach ($parentOptions as $option)
        <option value="{{ $option['id'] }}" @selected(old('parent_id', $category->parent_id ?? '') === $option['id'])>
            {{ $option['label'] }}
        </option>
    @endforeach
</x-admin.select>

<div class="mb-4">
    <label class="admin-label" for="description">Description</label>
    <textarea id="description" name="description" rows="4" class="admin-input">{{ old('description', $category->description ?? '') }}</textarea>
    @error('description')<p class="mt-1 text-sm text-mgv-danger">{{ $message }}</p>@enderror
</div>

<div class="mb-4">
    <label class="admin-label" for="image">Image</label>
    @if ($category?->image_path)
        <div class="mb-2 flex items-center gap-3">
            <img src="{{ $category->imageUrl() }}" alt="" class="h-12 w-auto rounded border border-mgv-line bg-white p-1">
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remove_image" value="1"> Remove image</label>
        </div>
    @endif
    <input id="image" type="file" name="image" accept="image/*" class="admin-input">
    @error('image')<p class="mt-1 text-sm text-mgv-danger">{{ $message }}</p>@enderror
</div>

<div class="grid gap-4 sm:grid-cols-2">
    <x-admin.input label="Sort order" name="sort_order" type="number" :value="old('sort_order', $category->sort_order ?? 0)" min="0" />
    <label class="mb-4 flex items-center gap-2 self-end text-sm">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $category->is_active ?? true))>
        Active
    </label>
</div>

<h3 class="mb-3 mt-6 text-sm font-semibold text-mgv-ink">SEO metadata</h3>
<x-admin.input label="Meta title" name="meta_title" :value="old('meta_title', $category->meta_title ?? '')" />
<div class="mb-4">
    <label class="admin-label" for="meta_description">Meta description</label>
    <textarea id="meta_description" name="meta_description" rows="2" class="admin-input">{{ old('meta_description', $category->meta_description ?? '') }}</textarea>
</div>
<x-admin.input label="Meta keywords" name="meta_keywords" :value="old('meta_keywords', $category->meta_keywords ?? '')" />
