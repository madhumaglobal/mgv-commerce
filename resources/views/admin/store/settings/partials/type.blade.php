<x-admin.card title="Store type" description="Choose where you sell. This controls the website's cart and checkout, and the recommended admin menu.">
    <form method="post" action="{{ route('admin.store.settings.update', 'type') }}" data-loading>
        @csrf @method('PUT')
        <fieldset class="mb-6 space-y-3">
            <legend class="admin-label">Where do you sell?</legend>
            @foreach (\App\Modules\Store\Enums\StoreType::cases() as $type)
                <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-mgv-line p-4 has-checked:border-mgv-accent has-checked:bg-mgv-accent/5">
                    <input type="radio" name="store_type" value="{{ $type->value }}" class="mt-1" required @checked(old('store_type', $data['store_type']) === $type->value)>
                    <span>
                        <span class="block text-sm font-semibold text-mgv-ink">{{ $type->label() }}</span>
                        <span class="block text-sm text-mgv-muted">{{ $type->description() }}</span>
                    </span>
                </label>
            @endforeach
            @error('store_type')<p class="mt-1 text-sm text-mgv-danger">{{ $message }}</p>@enderror
        </fieldset>

        <label class="mb-4 flex items-start gap-2 text-sm">
            <input type="checkbox" name="online_pricing" value="1" class="mt-1" @checked($errors->any() ? old('online_pricing') : $data['online_pricing'])>
            <span>
                Use separate online prices
                <span class="block text-mgv-muted">Adds an online price to each product. Leave it empty to sell at the shop price. Not used by offline stores.</span>
            </span>
        </label>

        <label class="mb-6 flex items-start gap-2 text-sm">
            <input type="checkbox" name="use_default_menu" value="1" class="mt-1" @checked($errors->any() ? old('use_default_menu') : $data['admin_menu'] === null)>
            <span>
                Use the recommended menu for this store type
                <span class="block text-mgv-muted">Replaces any changes made under Menu. Untick to keep the current menu.</span>
            </span>
        </label>

        <x-admin.button type="submit">Save store type</x-admin.button>
    </form>
</x-admin.card>
