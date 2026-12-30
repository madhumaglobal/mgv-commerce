<?php

namespace App\Modules\Catalog\Http\Requests;

use App\Core\Support\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GenerateVariantsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('web')?->can('products.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'axes' => ['required', 'array', 'min:1'],
            'axes.*.attribute_id' => ['required', 'string', Rule::exists('attributes', 'id')],
            'axes.*.attribute_value_ids' => ['required', 'array', 'min:1'],
            'axes.*.attribute_value_ids.*' => ['string', Rule::exists('attribute_values', 'id')],
            'regular_price' => ['required', 'regex:'.Money::INPUT_PATTERN],
            'sale_price' => ['nullable', 'regex:'.Money::INPUT_PATTERN],
            'cost_price' => ['nullable', 'regex:'.Money::INPUT_PATTERN],
            'stock_reference' => ['nullable', 'string', 'max:100'],
        ];
    }
}
