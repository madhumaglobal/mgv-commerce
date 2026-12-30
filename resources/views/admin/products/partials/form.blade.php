@php
    $product = $product ?? null;
    $variant = $defaultVariant ?? $product?->defaultVariant;
    $soldByWeight = old('sold_by', $product?->sold_by?->value ?? 'piece') === 'weight';
    $weightUnitCode = old('weight_unit', $product?->weight_unit ?: 'kg');
    $weightUnitSymbol = collect($weightUnits ?? [])->firstWhere('code', $weightUnitCode)?->displaySymbol() ?? \App\Core\Support\Quantity::unit((string) $weightUnitCode);
@endphp

<div class="grid gap-4 lg:grid-cols-2">
    <x-admin.input label="Product name" name="name" :value="old('name', $product->name ?? '')" required />
    <x-admin.input label="Slug" name="slug" :value="old('slug', $product->slug ?? '')" placeholder="Auto-generated if empty" />
</div>

<div class="grid gap-4 lg:grid-cols-3">
    <x-admin.input label="SKU" name="sku" :value="old('sku', $product->sku ?? '')" placeholder="Unique purchasable SKU" />
    <x-admin.input label="Barcode" name="barcode" :value="old('barcode', $product->barcode ?? '')" />
    <x-admin.select label="Tax class" name="tax_class">
        @foreach ($taxClasses as $taxClass)
            <option value="{{ $taxClass->code }}" @selected(old('tax_class', $product->tax_class ?? 'standard') === $taxClass->code)>{{ $taxClass->name }}</option>
        @endforeach
    </x-admin.select>
</div>

<div class="grid gap-4 lg:grid-cols-3">
    <x-admin.select label="Sold by" name="sold_by" data-sold-by>
        @foreach ($soldByOptions as $soldBy)
            <option value="{{ $soldBy->value }}" @selected(old('sold_by', $product?->sold_by?->value ?? 'piece') === $soldBy->value)>{{ $soldBy->label() }}</option>
        @endforeach
    </x-admin.select>
    <div data-weight-unit @class(['hidden' => ! $soldByWeight])>
        <x-admin.select label="Unit" name="weight_unit" data-weight-unit-select>
            @foreach ($weightUnits as $unit)
                <option value="{{ $unit->code }}" data-symbol="{{ $unit->displaySymbol() }}" @selected($weightUnitCode === $unit->code)>{{ $unit->dropdownLabel() }}</option>
            @endforeach
        </x-admin.select>
    </div>
    <x-admin.select label="Type" name="type" :disabled="$product !== null">
        @foreach ($types as $type)
            <option value="{{ $type->value }}" @selected(old('type', $product?->type->value ?? 'simple') === $type->value)>{{ $type->label() }}</option>
        @endforeach
    </x-admin.select>
    @if ($product)
        <input type="hidden" name="type" value="{{ $product->type->value }}">
    @endif
    <x-admin.select label="Status" name="status">
        @foreach ($statuses as $status)
            <option value="{{ $status->value }}" @selected(old('status', $product?->status->value ?? 'draft') === $status->value)>{{ $status->label() }}</option>
        @endforeach
    </x-admin.select>
    <label class="mb-4 flex items-center gap-2 self-end text-sm">
        <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $product->is_featured ?? false))>
        Featured
    </label>
</div>

<div class="mb-4">
    <label class="admin-label" for="short_description">Short description</label>
    <textarea id="short_description" name="short_description" rows="2" class="admin-input">{{ old('short_description', $product->short_description ?? '') }}</textarea>
</div>
<div class="mb-4">
    <label class="admin-label" for="description">Full description</label>
    <textarea id="description" name="description" rows="6" class="admin-input">{{ old('description', $product->description ?? '') }}</textarea>
</div>

<div class="grid gap-4 lg:grid-cols-2">
    <x-admin.select label="Brand" name="brand_id">
        <option value="">— None —</option>
        @foreach ($brands as $brand)
            <option value="{{ $brand->id }}" @selected(old('brand_id', $product->brand_id ?? '') === $brand->id)>{{ $brand->name }}</option>
        @endforeach
    </x-admin.select>
    <div class="mb-4">
        <label class="admin-label">Categories</label>
        <select name="category_ids[]" multiple class="admin-input min-h-28">
            @foreach ($categoryOptions as $option)
                <option value="{{ $option['id'] }}" @selected(in_array($option['id'], old('category_ids', $product?->categories->pluck('id')->all() ?? []), true))>
                    {{ $option['label'] }}
                </option>
            @endforeach
        </select>
    </div>
</div>

<h3 class="mb-3 mt-4 text-sm font-semibold text-mgv-ink">Pricing (default purchasable variant)</h3>
<div class="grid gap-4 lg:grid-cols-4">
    <div data-price-field data-piece-label="Regular price" data-weight-label="Regular price per {unit}">
        <x-admin.input label="{{ $soldByWeight ? 'Regular price per '.$weightUnitSymbol : 'Regular price' }}" name="regular_price" :value="old('regular_price', \App\Core\Support\Money::input($variant->regular_price ?? '0'))" inputmode="decimal" required />
    </div>
    <div data-piece-price @class(['hidden' => $soldByWeight])>
        <x-admin.input label="Sale price" name="sale_price" :value="old('sale_price', \App\Core\Support\Money::input($variant->sale_price ?? ''))" inputmode="decimal" />
    </div>
    @if (config('mgv.store.online_pricing', true))
        <div data-piece-price @class(['hidden' => $soldByWeight])>
            <x-admin.input label="Online price" name="online_price" :value="old('online_price', \App\Core\Support\Money::input($variant->online_price ?? ''))" inputmode="decimal" placeholder="Same as shop price" />
        </div>
    @endif
    <div data-price-field data-piece-label="Cost price (admin)" data-weight-label="Cost price per {unit}">
        <x-admin.input label="{{ $soldByWeight ? 'Cost price per '.$weightUnitSymbol : 'Cost price (admin)' }}" name="cost_price" :value="old('cost_price', \App\Core\Support\Money::input($variant->cost_price ?? ''))" inputmode="decimal" />
    </div>
    <x-admin.input label="Stock reference" name="stock_reference" :value="old('stock_reference', $variant->stock_reference ?? '')" />
</div>
<p class="mb-4 text-xs text-mgv-muted {{ $soldByWeight ? '' : 'hidden' }}" data-weight-price-note>The website charges the regular price. Counter sales and new orders start with it, and you can change it for each sale.</p>

@if (config('mgv.store.product_dimensions', true))
    <h3 class="mb-3 mt-4 text-sm font-semibold text-mgv-ink">Dimensions</h3>
    <div class="grid gap-4 lg:grid-cols-4">
        <x-admin.input label="Weight" name="weight" :value="old('weight', $product->weight ?? '')" />
        <x-admin.input label="Length" name="length" :value="old('length', $product->length ?? '')" />
        <x-admin.input label="Width" name="width" :value="old('width', $product->width ?? '')" />
        <x-admin.input label="Height" name="height" :value="old('height', $product->height ?? '')" />
    </div>
@endif

@if (config('mgv.store.product_seo', true))
    <h3 class="mb-3 mt-4 text-sm font-semibold text-mgv-ink">SEO</h3>
    <x-admin.input label="SEO title" name="seo_title" :value="old('seo_title', $product->seo_title ?? '')" />
    <div class="mb-4">
        <label class="admin-label" for="seo_description">SEO description</label>
        <textarea id="seo_description" name="seo_description" rows="2" class="admin-input">{{ old('seo_description', $product->seo_description ?? '') }}</textarea>
    </div>
@endif

<div class="mb-4">
    <label class="admin-label">Related products</label>
    <select name="related_product_ids[]" multiple class="admin-input min-h-28">
        @foreach ($relatedOptions as $related)
            <option value="{{ $related->id }}" @selected(in_array($related->id, old('related_product_ids', $product?->relatedProducts->pluck('id')->all() ?? []), true))>
                {{ $related->name }}
            </option>
        @endforeach
    </select>
</div>

<div class="mb-4">
    <label class="admin-label" for="images">Images / gallery</label>
    <input id="images" type="file" name="images[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple class="admin-input">
    <p class="mt-1 text-xs text-mgv-muted">JPEG, PNG, WebP, or GIF · max 5MB each</p>
</div>
