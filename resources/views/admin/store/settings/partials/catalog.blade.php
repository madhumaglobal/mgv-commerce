<x-admin.card title="Catalog settings" description="Choose which extra fields appear when you add or edit a product, and what visitors see on your website. Saved product values stay in place if a field is hidden.">
    <form method="post" action="{{ route('admin.store.settings.update', 'catalog') }}" data-loading>
        @csrf @method('PUT')
        @php $catalog = $data['catalog']; @endphp

        <label class="mb-4 flex items-start gap-2 text-sm">
            <input type="checkbox" name="product_seo" value="1" class="mt-1" @checked($errors->any() ? old('product_seo') : ($catalog['product_seo'] ?? true))>
            <span>
                Product SEO fields
                <span class="block text-mgv-muted">Shows SEO title and SEO description on the product form. Store pages still use the product name when SEO is hidden.</span>
            </span>
        </label>

        <label class="mb-4 flex items-start gap-2 text-sm">
            <input type="checkbox" name="product_dimensions" value="1" class="mt-1" @checked($errors->any() ? old('product_dimensions') : ($catalog['product_dimensions'] ?? true))>
            <span>
                Product dimensions
                <span class="block text-mgv-muted">Shows shipping weight, length, width, and height on the product form.</span>
            </span>
        </label>

        <fieldset class="mt-6 mb-6 border-t border-mgv-line">
            <legend class="pr-2 text-sm font-semibold text-mgv-ink">Website display</legend>
            <label class="mt-3 mb-4 flex items-start gap-2 text-sm">
                <input type="checkbox" name="show_prices" value="1" class="mt-1" @checked($errors->any() ? old('show_prices') : ($catalog['show_prices'] ?? true))>
                <span>
                    Show product prices
                    <span class="block text-mgv-muted">Shows prices on product cards and product pages. Turning this off also hides price filters and price sorting. Cart and checkout still show prices when online ordering is on.</span>
                </span>
            </label>
            <label class="flex items-start gap-2 text-sm">
                <input type="checkbox" name="show_filters" value="1" class="mt-1" @checked($errors->any() ? old('show_filters') : ($catalog['show_filters'] ?? true))>
                <span>
                    Show product filters
                    <span class="block text-mgv-muted">Shows the filter options on product, category, brand and search pages.</span>
                </span>
            </label>
        </fieldset>

        <x-admin.button type="submit">Save catalog settings</x-admin.button>
    </form>
</x-admin.card>
