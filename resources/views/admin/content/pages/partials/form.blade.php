@php $page = $page ?? null; @endphp

<x-admin.input label="Title" name="title" :value="old('title', $page->title ?? '')" required />

@if ($page?->is_system)
    <div class="mb-4">
        <label class="admin-label">Slug</label>
        <div class="admin-input bg-slate-50 text-mgv-muted">{{ $page->slug }} (system)</div>
    </div>
@else
    <x-admin.input label="Slug" name="slug" :value="old('slug', $page->slug ?? '')" placeholder="Auto-generated if empty" />
@endif

<div class="mb-4">
    <label class="admin-label" for="body">Body</label>
    <textarea id="body" name="body" rows="10" class="admin-input font-mono text-sm">{{ old('body', $page->body ?? '') }}</textarea>
    <p class="mt-1 text-xs text-mgv-muted">Allowed HTML: paragraphs, lists, headings, links, bold/italic. Scripts and unsafe markup are stripped.</p>
</div>

<div class="grid gap-4 sm:grid-cols-2">
    <x-admin.input label="Sort order" name="sort_order" type="number" :value="old('sort_order', $page->sort_order ?? 0)" min="0" />
    <label class="mb-4 flex items-center gap-2 self-end text-sm">
        <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $page->is_published ?? false))>
        Published
    </label>
</div>

<h3 class="mb-3 mt-6 text-sm font-semibold text-mgv-ink">SEO metadata</h3>
<x-admin.input label="SEO title" name="seo_title" :value="old('seo_title', $page->seo_title ?? '')" />
<div class="mb-4">
    <label class="admin-label" for="seo_description">SEO description</label>
    <textarea id="seo_description" name="seo_description" rows="2" class="admin-input">{{ old('seo_description', $page->seo_description ?? '') }}</textarea>
</div>
