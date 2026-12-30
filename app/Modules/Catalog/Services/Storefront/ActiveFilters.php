<?php

namespace App\Modules\Catalog\Services\Storefront;

use Illuminate\Http\Request;
use Illuminate\Support\Arr;

/**
 * Labels and removal links for the filters currently applied to a product listing.
 */
class ActiveFilters
{
    /**
     * @param  array<string, mixed>  $filters
     * @param  array<string, mixed>  $facets
     * @return list<array{label: string, url: string}>
     */
    public function chips(Request $request, array $filters, array $facets, string $currency): array
    {
        $query = Arr::except($request->query(), ['page']);
        $without = fn (string ...$keys): string => $this->url($request, Arr::except($query, $keys));
        $chips = [];

        if (filled($filters['category_id'] ?? null)) {
            $category = collect($facets['categories'])->flatMap(fn ($root) => [$root, ...$root->children])->firstWhere('id', $filters['category_id']);
            $chips[] = ['label' => $category?->name ?? 'Category', 'url' => $without('category')];
        }

        if (filled($filters['brand_id'] ?? null)) {
            $brand = collect($facets['brands'])->firstWhere('id', $filters['brand_id']);
            $chips[] = ['label' => $brand?->name ?? 'Brand', 'url' => $without('brand')];
        }

        $min = is_numeric($filters['price_min'] ?? null) ? $filters['price_min'] : null;
        $max = is_numeric($filters['price_max'] ?? null) ? $filters['price_max'] : null;

        if ($min !== null || $max !== null) {
            $label = match (true) {
                $min !== null && $max !== null => "{$currency}{$min} – {$currency}{$max}",
                $min !== null => "From {$currency}{$min}",
                default => "Up to {$currency}{$max}",
            };
            $chips[] = ['label' => $label, 'url' => $without('price_min', 'price_max')];
        }

        foreach ($facets['attributes'] as $attribute) {
            $selected = $filters['attrs'][$attribute->code] ?? null;

            if ($selected === null || $selected === '' || $selected === []) {
                continue;
            }

            $values = array_filter((array) $selected, 'is_scalar');

            foreach ($values as $value) {
                $remaining = array_values(array_diff(array_map('strval', $values), [(string) $value]));
                $attrs = Arr::except((array) $filters['attrs'], [$attribute->code]);
                $next = Arr::except($query, ['attrs']);

                if ($remaining !== []) {
                    $attrs[$attribute->code] = $remaining;
                }

                if ($attrs !== []) {
                    $next['attrs'] = $attrs;
                }

                $label = $attribute->type->value === 'boolean'
                    ? $attribute->name.': '.((string) $value === '1' || $value === true ? 'Yes' : 'No')
                    : ($attribute->values->firstWhere('value', (string) $value)?->label ?? (string) $value);

                $chips[] = ['label' => $label, 'url' => $this->url($request, $next)];
            }
        }

        return $chips;
    }

    /**
     * @param  array<string, mixed>  $query
     */
    private function url(Request $request, array $query): string
    {
        $string = Arr::query($query);

        return $request->url().($string === '' ? '' : '?'.$string);
    }
}
