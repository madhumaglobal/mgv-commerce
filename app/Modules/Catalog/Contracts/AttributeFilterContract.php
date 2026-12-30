<?php

namespace App\Modules\Catalog\Contracts;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

interface AttributeFilterContract
{
    /**
     * Apply attribute filters to a product query.
     *
     * Expected filter shape:
     * [
     *   'color' => ['red', 'blue'],          // select/color by value codes
     *   'size' => ['attribute_value_id' => '01…'],
     *   'weight' => ['min' => 1, 'max' => 10],
     *   'organic' => true,
     *   'material' => 'cotton',
     * ]
     *
     * Keys may be attribute code or attribute id.
     *
     * @param  Builder<Model>  $productQuery
     * @param  array<string, mixed>  $filters
     * @return Builder<Model>
     */
    public function apply(Builder $productQuery, array $filters): Builder;
}
