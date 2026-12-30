<?php

namespace App\Modules\Catalog\Services;

use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use Illuminate\Support\Str;

class SkuGenerator
{
    public function unique(?string $preferred = null, ?string $ignoreVariantId = null, ?string $ignoreProductId = null): string
    {
        $base = Str::upper(Str::slug($preferred ?: 'SKU', '-'));
        $base = $base !== '' ? $base : 'SKU';
        $candidate = $base;
        $suffix = 2;

        while ($this->exists($candidate, $ignoreVariantId, $ignoreProductId)) {
            $candidate = $base.'-'.$suffix;
            $suffix++;
        }

        return $candidate;
    }

    public function exists(string $sku, ?string $ignoreVariantId = null, ?string $ignoreProductId = null): bool
    {
        $variantExists = ProductVariant::query()
            ->where('sku', $sku)
            ->when($ignoreVariantId, fn ($q) => $q->whereKeyNot($ignoreVariantId))
            ->exists();

        if ($variantExists) {
            return true;
        }

        return Product::query()
            ->where('sku', $sku)
            ->when($ignoreProductId, fn ($q) => $q->whereKeyNot($ignoreProductId))
            ->exists();
    }
}
