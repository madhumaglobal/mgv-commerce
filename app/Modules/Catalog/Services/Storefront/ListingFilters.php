<?php

namespace App\Modules\Catalog\Services\Storefront;

use Illuminate\Http\Request;

/**
 * Reads product listing filters from the query string, ignoring any the store has turned off.
 */
class ListingFilters
{
    /**
     * @return array<string, mixed>
     */
    public function fromRequest(Request $request): array
    {
        $showFilters = (bool) config('mgv.store.show_filters', true);
        $showPrices = (bool) config('mgv.store.show_prices', true);
        $sort = $request->string('sort')->toString() ?: 'newest';

        if (! $showPrices && str_starts_with($sort, 'price_')) {
            $sort = 'newest';
        }

        $filters = [
            'q' => $request->string('q')->toString() ?: null,
            'sort' => $sort,
        ];

        if (! $showFilters) {
            return $filters;
        }

        return [
            ...$filters,
            'brand_id' => $request->string('brand')->toString() ?: null,
            'category_id' => $request->string('category')->toString() ?: null,
            'price_min' => $showPrices ? $request->input('price_min') : null,
            'price_max' => $showPrices ? $request->input('price_max') : null,
            'attrs' => (array) $request->input('attrs', []),
        ];
    }

    public function enabled(): bool
    {
        return (bool) config('mgv.store.show_filters', true);
    }
}
