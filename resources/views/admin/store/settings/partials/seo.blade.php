<x-admin.card title="Store SEO defaults">
    <form method="post" action="{{ route('admin.store.settings.update', 'seo') }}" data-loading>
        @csrf @method('PUT')
        @php $seo = $data['seo']; @endphp
        <x-admin.input label="Default meta title" name="meta_title" :value="old('meta_title', $seo['meta_title'])" maxlength="70" />
        <div class="mb-4">
            <label class="admin-label" for="meta_description">Default meta description</label>
            <textarea id="meta_description" name="meta_description" rows="3" class="admin-input" maxlength="160">{{ old('meta_description', $seo['meta_description']) }}</textarea>
            @error('meta_description')<p class="mt-1 text-sm text-mgv-danger">{{ $message }}</p>@enderror
        </div>
        <x-admin.input label="Default meta keywords" name="meta_keywords" :value="old('meta_keywords', $seo['meta_keywords'])" />
        <x-admin.button type="submit">Save SEO defaults</x-admin.button>
    </form>
</x-admin.card>