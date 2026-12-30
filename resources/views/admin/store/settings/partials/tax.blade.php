<x-admin.card title="Tax settings">
    <p class="mb-4 text-sm text-mgv-muted">
        Global tax behaviour for the storefront. Country/state rates and product tax classes are managed under
        <a class="text-mgv-accent underline" href="{{ route('admin.tax.classes.index') }}">Tax</a>.
        No national tax schedules (including GST) are hard-coded.
    </p>
    <form method="post" action="{{ route('admin.store.settings.update', 'tax') }}" data-loading>
        @csrf @method('PUT')
        @php $tax = $data['tax']; @endphp
        <label class="mb-3 flex items-center gap-2 text-sm"><input type="checkbox" name="tax_enabled" value="1" @checked(old('tax_enabled', $tax['tax_enabled']))> Enable tax</label>
        <label class="mb-3 flex items-center gap-2 text-sm"><input type="checkbox" name="prices_include_tax" value="1" @checked(old('prices_include_tax', $tax['prices_include_tax']))> Prices include tax</label>
        <x-admin.input label="Default tax rate (%)" name="default_tax_rate" type="number" :value="old('default_tax_rate', \App\Core\Support\Money::input((string) $tax['default_tax_rate']))" step="0.01" min="0" required />
        <p class="mb-4 -mt-2 text-xs text-mgv-muted">Used only when no matching country/state rate exists for a tax class.</p>
        <x-admin.input label="Tax label" name="tax_label" :value="old('tax_label', $tax['tax_label'])" required />
        <x-admin.button type="submit">Save tax settings</x-admin.button>
    </form>
</x-admin.card>
