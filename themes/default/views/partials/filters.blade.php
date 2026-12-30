<form id="filters-form" method="get" action="{{ url()->current() }}" class="flex min-h-0 flex-1 flex-col" data-filters-form>
    @if (filled($filters['q'] ?? null))
        <input type="hidden" name="q" value="{{ $filters['q'] }}">
    @endif

    <div class="flex flex-1 flex-col divide-y divide-sf-line overflow-y-auto px-5 lg:overflow-visible lg:px-0 lg:pr-1 lg:*:first:pt-0">
        @unless ($hideCategories ?? false)
            @if ($facets['categories']->isNotEmpty())
                <fieldset class="py-5 lg:pt-0">
                    <legend class="float-left mb-3 w-full text-sm font-semibold">Category</legend>
                    <div class="clear-both flex max-h-64 flex-col gap-2 overflow-y-auto text-sm">
                        <label class="flex cursor-pointer items-center gap-2.5"><input type="radio" name="category" value="" @checked(blank($filters['category_id'] ?? null))> All categories</label>
                        @foreach ($facets['categories'] as $facetCategory)
                            <label class="flex cursor-pointer items-center gap-2.5"><input type="radio" name="category" value="{{ $facetCategory->id }}" @checked(($filters['category_id'] ?? null) === $facetCategory->id)> {{ $facetCategory->name }}</label>
                            @foreach ($facetCategory->children as $facetChild)
                                <label class="ml-6 flex cursor-pointer items-center gap-2.5 text-sf-muted"><input type="radio" name="category" value="{{ $facetChild->id }}" @checked(($filters['category_id'] ?? null) === $facetChild->id)> {{ $facetChild->name }}</label>
                            @endforeach
                        @endforeach
                    </div>
                </fieldset>
            @endif
        @endunless

        @unless ($hideBrands ?? false)
            @if ($facets['brands']->isNotEmpty())
                <fieldset class="py-5 lg:first:pt-0">
                    <legend class="float-left mb-3 w-full text-sm font-semibold">Brand</legend>
                    <div class="clear-both flex max-h-56 flex-col gap-2 overflow-y-auto text-sm">
                        <label class="flex cursor-pointer items-center gap-2.5"><input type="radio" name="brand" value="" @checked(blank($filters['brand_id'] ?? null))> All brands</label>
                        @foreach ($facets['brands'] as $facetBrand)
                            <label class="flex cursor-pointer items-center gap-2.5"><input type="radio" name="brand" value="{{ $facetBrand->id }}" @checked(($filters['brand_id'] ?? null) === $facetBrand->id)> {{ $facetBrand->name }}</label>
                        @endforeach
                    </div>
                </fieldset>
            @endif
        @endunless

        @if ($showPrices)
            <fieldset class="py-5">
                <legend class="float-left mb-3 w-full text-sm font-semibold">Price ({{ $currencySymbol }})</legend>
                <div class="clear-both grid grid-cols-2 gap-2">
                    <input type="number" step="0.01" min="0" name="price_min" value="{{ is_numeric($filters['price_min'] ?? null) ? $filters['price_min'] : '' }}" placeholder="Min" aria-label="Minimum price" class="sf-input min-h-10 py-2">
                    <input type="number" step="0.01" min="0" name="price_max" value="{{ is_numeric($filters['price_max'] ?? null) ? $filters['price_max'] : '' }}" placeholder="Max" aria-label="Maximum price" class="sf-input min-h-10 py-2">
                </div>
            </fieldset>
        @endif

        @foreach ($facets['attributes'] as $attribute)
            @if ($attribute->values->isNotEmpty() || $attribute->type->value === 'boolean')
                <fieldset class="py-5">
                    <legend class="float-left mb-3 w-full text-sm font-semibold">{{ $attribute->name }}</legend>
                    @if ($attribute->type->value === 'boolean')
                        <select name="attrs[{{ $attribute->code }}]" class="sf-input clear-both min-h-10 py-2" aria-label="{{ $attribute->name }}">
                            <option value="">Any</option>
                            <option value="1" @selected(($filters['attrs'][$attribute->code] ?? null) === '1' || ($filters['attrs'][$attribute->code] ?? null) === true)>Yes</option>
                            <option value="0" @selected(($filters['attrs'][$attribute->code] ?? null) === '0' || ($filters['attrs'][$attribute->code] ?? null) === false)>No</option>
                        </select>
                    @else
                        <div class="clear-both flex max-h-56 flex-col gap-2 overflow-y-auto text-sm">
                            @foreach ($attribute->values as $value)
                                <label class="flex cursor-pointer items-center gap-2.5">
                                    <input type="checkbox" name="attrs[{{ $attribute->code }}][]" value="{{ $value->value }}" @checked(in_array($value->value, (array) ($filters['attrs'][$attribute->code] ?? []), true))>
                                    {{ $value->label }}
                                </label>
                            @endforeach
                        </div>
                    @endif
                </fieldset>
            @endif
        @endforeach
    </div>

    <div class="flex shrink-0 gap-2 border-t border-sf-line p-4 lg:px-0">
        <button type="submit" class="sf-btn min-h-10 flex-1 px-3 py-2">Apply filters</button>
        @if ($activeFilters !== [])
            <a href="{{ $clearUrl }}" class="sf-btn-secondary min-h-10 px-3 py-2">Reset</a>
        @endif
    </div>
</form>
