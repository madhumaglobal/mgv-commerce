<x-admin.card title="Inventory settings">
    <form method="post" action="{{ route('admin.store.settings.update', 'inventory') }}" data-loading>
        @csrf @method('PUT')
        @php $inventory = $data['inventory']; @endphp
        <label class="mb-3 flex items-center gap-2 text-sm"><input type="checkbox" name="track_inventory" value="1" @checked(old('track_inventory', $inventory['track_inventory']))> Track inventory</label>
        <label class="mb-3 flex items-center gap-2 text-sm"><input type="checkbox" name="allow_backorders" value="1" @checked(old('allow_backorders', $inventory['allow_backorders']))> Allow backorders</label>
        <label class="mb-3 flex items-center gap-2 text-sm"><input type="checkbox" name="hide_out_of_stock" value="1" @checked(old('hide_out_of_stock', $inventory['hide_out_of_stock']))> Hide out-of-stock products</label>
        <x-admin.input label="Low-stock threshold" name="low_stock_threshold" type="number" :value="old('low_stock_threshold', $inventory['low_stock_threshold'])" min="0" required />

        <div class="mb-4">
            <label class="mb-1 block text-sm font-medium" for="stock_reduction_policy">Stock reduction policy</label>
            <select id="stock_reduction_policy" name="stock_reduction_policy" class="admin-input" required>
                @foreach (\App\Modules\Inventory\Enums\StockReductionPolicy::cases() as $policy)
                    <option value="{{ $policy->value }}" @selected(old('stock_reduction_policy', $inventory['stock_reduction_policy'] ?? 'on_place') === $policy->value)>
                        {{ $policy->label() }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="mb-4">
            <label class="mb-1 block text-sm font-medium" for="stock_restoration_policy">Stock restoration policy</label>
            <select id="stock_restoration_policy" name="stock_restoration_policy" class="admin-input" required>
                @foreach (\App\Modules\Inventory\Enums\StockRestorationPolicy::cases() as $policy)
                    <option value="{{ $policy->value }}" @selected(old('stock_restoration_policy', $inventory['stock_restoration_policy'] ?? 'on_cancel_or_refund') === $policy->value)>
                        {{ $policy->label() }}
                    </option>
                @endforeach
            </select>
            <p class="mt-1 text-xs text-mgv-muted">Restores are idempotent — duplicate cancel/refund events never restore twice.</p>
        </div>

        <x-admin.button type="submit">Save inventory settings</x-admin.button>
    </form>
</x-admin.card>
