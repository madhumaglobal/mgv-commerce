<x-admin.card title="Maintenance mode" description="When enabled, storefront visitors see the maintenance page.">
    <form method="post" action="{{ route('admin.store.settings.update', 'maintenance') }}" data-loading>
        @csrf @method('PUT')
        @php $maintenance = $data['maintenance']; @endphp
        <label class="mb-3 flex items-center gap-2 text-sm"><input type="checkbox" name="enabled" value="1" @checked(old('enabled', $maintenance['enabled']))> Enable maintenance mode</label>
        <label class="mb-3 flex items-center gap-2 text-sm"><input type="checkbox" name="allow_admin_access" value="1" @checked(old('allow_admin_access', $maintenance['allow_admin_access']))> Allow logged-in admins to browse the storefront</label>
        <div class="mb-4">
            <label class="admin-label" for="message">Maintenance message</label>
            <textarea id="message" name="message" rows="4" class="admin-input" required>{{ old('message', $maintenance['message']) }}</textarea>
            @error('message')<p class="mt-1 text-sm text-mgv-danger">{{ $message }}</p>@enderror
        </div>
        <x-admin.button type="submit">Save maintenance settings</x-admin.button>
    </form>
</x-admin.card>