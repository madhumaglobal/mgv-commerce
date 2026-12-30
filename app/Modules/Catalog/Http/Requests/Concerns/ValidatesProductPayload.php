<?php

namespace App\Modules\Catalog\Http\Requests\Concerns;

use App\Core\Support\Money;
use App\Modules\Catalog\Enums\ProductStatus;
use App\Modules\Catalog\Enums\ProductType;
use App\Modules\Catalog\Enums\SoldBy;
use App\Modules\Catalog\Models\Product;
use Illuminate\Validation\Rule;

trait ValidatesProductPayload
{
    /**
     * @return array<string, mixed>
     */
    protected function productRules(bool $updating = false): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash'],
            'sku' => ['nullable', 'string', 'max:100'],
            'barcode' => ['nullable', 'string', 'max:100'],
            'type' => [$updating ? 'sometimes' : 'required', Rule::in(ProductType::values())],
            'sold_by' => ['sometimes', Rule::in(SoldBy::values())],
            'weight_unit' => [
                'nullable',
                'required_if:sold_by,weight',
                'string',
                'max:32',
                Rule::exists('weight_units', 'code')->where(function ($query) {
                    $query->where('is_active', true);
                    $product = $this->route('product');
                    if ($product instanceof Product && filled($product->weight_unit)) {
                        $query->orWhere('code', $product->weight_unit);
                    }
                }),
            ],
            'status' => ['required', Rule::in(ProductStatus::values())],
            'short_description' => ['nullable', 'string', 'max:1000'],
            'description' => ['nullable', 'string', 'max:50000'],
            'brand_id' => ['nullable', 'string', Rule::exists('brands', 'id')],
            'category_ids' => ['sometimes', 'array'],
            'category_ids.*' => ['string', Rule::exists('categories', 'id')],
            'related_product_ids' => ['sometimes', 'array'],
            'related_product_ids.*' => ['string', Rule::exists('products', 'id')],
            'attribute_ids' => ['sometimes', 'array'],
            'attribute_ids.*' => ['string', Rule::exists('attributes', 'id')],
            'variation_attribute_ids' => ['sometimes', 'array'],
            'variation_attribute_ids.*' => ['string', Rule::exists('attributes', 'id')],
            'regular_price' => ['required', 'regex:'.Money::INPUT_PATTERN],
            'sale_price' => ['nullable', 'regex:'.Money::INPUT_PATTERN],
            'online_price' => ['nullable', 'regex:'.Money::INPUT_PATTERN],
            'cost_price' => ['nullable', 'regex:'.Money::INPUT_PATTERN],
            'tax_class' => ['nullable', 'string', 'max:50', Rule::exists('tax_classes', 'code')->where('is_active', true)],
            'weight' => ['nullable', 'regex:/^\d+(\.\d{1,4})?$/'],
            'length' => ['nullable', 'regex:/^\d+(\.\d{1,4})?$/'],
            'width' => ['nullable', 'regex:/^\d+(\.\d{1,4})?$/'],
            'height' => ['nullable', 'regex:/^\d+(\.\d{1,4})?$/'],
            'stock_reference' => ['nullable', 'string', 'max:100'],
            'is_featured' => ['sometimes', 'boolean'],
            'seo_title' => ['nullable', 'string', 'max:70'],
            'seo_description' => ['nullable', 'string', 'max:160'],
            'images' => ['sometimes', 'array', 'max:12'],
            'images.*' => ['image', 'mimes:jpeg,jpg,png,webp,gif', 'max:5120'],
            'variants' => ['sometimes', 'array'],
            'variants.*.id' => ['nullable', 'string', Rule::exists('product_variants', 'id')],
            'variants.*.sku' => ['required_with:variants', 'string', 'max:100'],
            'variants.*.barcode' => ['nullable', 'string', 'max:100'],
            'variants.*.name' => ['nullable', 'string', 'max:255'],
            'variants.*.regular_price' => ['required_with:variants', 'regex:'.Money::INPUT_PATTERN],
            'variants.*.sale_price' => ['nullable', 'regex:'.Money::INPUT_PATTERN],
            'variants.*.online_price' => ['nullable', 'regex:'.Money::INPUT_PATTERN],
            'variants.*.cost_price' => ['nullable', 'regex:'.Money::INPUT_PATTERN],
            'variants.*.stock_reference' => ['nullable', 'string', 'max:100'],
            'variants.*.is_active' => ['sometimes', 'boolean'],
            'variants.*.is_default' => ['sometimes', 'boolean'],
            'variants.*.sort_order' => ['nullable', 'integer', 'min:0'],
        ];
    }

    protected function prepareProductBooleans(): void
    {
        $merge = [];
        foreach (['is_featured'] as $field) {
            if ($this->has($field)) {
                $merge[$field] = $this->boolean($field);
            }
        }
        if ($this->input('sold_by') === SoldBy::Weight->value && blank($this->input('weight_unit'))) {
            $merge['weight_unit'] = 'kg';
        }
        if ($this->filled('sold_by') && $this->input('sold_by') !== SoldBy::Weight->value) {
            $merge['weight_unit'] = null;
        }
        $this->merge($merge);

        $hidden = [];
        if (! config('mgv.store.product_seo', true)) {
            $hidden = [...$hidden, 'seo_title', 'seo_description'];
        }
        if (! config('mgv.store.product_dimensions', true)) {
            $hidden = [...$hidden, 'weight', 'length', 'width', 'height'];
        }
        if ($hidden !== []) {
            $this->replace($this->except($hidden));
        }
    }
}
