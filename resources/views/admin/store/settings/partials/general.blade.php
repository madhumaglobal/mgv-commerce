<x-admin.card title="General" description="Store identity and branding assets.">
    <form method="post" action="{{ route('admin.store.settings.update', 'general') }}" enctype="multipart/form-data" data-loading>
        @csrf
        @method('PUT')
        <x-admin.input label="Store name" name="name" :value="old('name', $data['name'])" required />
        <div class="mb-4">
            <label class="admin-label" for="description">Store description</label>
            <textarea id="description" name="description" rows="4" class="admin-input">{{ old('description', $data['description']) }}</textarea>
            @error('description')<p class="mt-1 text-sm text-mgv-danger">{{ $message }}</p>@enderror
        </div>
        <div class="mb-4">
            <label class="admin-label" for="logo">Logo</label>
            @if ($data['logo_url'])
                <div class="mb-2 flex items-center gap-3">
                    <img src="{{ $data['logo_url'] }}" alt="Logo" class="h-12 w-auto rounded border border-mgv-line bg-white p-1">
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remove_logo" value="1"> Remove logo</label>
                </div>
            @else
                <div class="mb-2 flex items-center gap-3">
                    <img src="{{ asset(config('mgv.store.default_logo')) }}" alt="Default logo" class="h-10 w-auto rounded border border-mgv-line bg-white p-1.5">
                    <span class="text-sm text-mgv-muted">Using the default logo</span>
                </div>
            @endif
            <input id="logo" type="file" name="logo" accept="image/*" class="admin-input">
            @error('logo')<p class="mt-1 text-sm text-mgv-danger">{{ $message }}</p>@enderror
        </div>
        <div class="mb-4">
            <label class="admin-label" for="favicon">Favicon</label>
            @if ($data['favicon_url'])
                <div class="mb-2 flex items-center gap-3">
                    <img src="{{ $data['favicon_url'] }}" alt="Favicon" class="h-8 w-8 rounded border border-mgv-line bg-white p-1">
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remove_favicon" value="1"> Remove favicon</label>
                </div>
            @else
                <div class="mb-2 flex items-center gap-3">
                    <img src="{{ asset(config('mgv.store.default_favicon')) }}" alt="Default favicon" class="h-8 w-8 rounded border border-mgv-line bg-white p-1">
                    <span class="text-sm text-mgv-muted">Using the default favicon</span>
                </div>
            @endif
            <input id="favicon" type="file" name="favicon" accept="image/*" class="admin-input">
            @error('favicon')<p class="mt-1 text-sm text-mgv-danger">{{ $message }}</p>@enderror
        </div>
        <x-admin.button type="submit">Save general settings</x-admin.button>
    </form>
</x-admin.card>