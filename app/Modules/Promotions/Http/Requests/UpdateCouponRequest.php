<?php

namespace App\Modules\Promotions\Http\Requests;

use App\Modules\Promotions\Enums\CouponType;
use App\Modules\Promotions\Models\Coupon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCouponRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('web')?->can('promotions.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Coupon $coupon */
        $coupon = $this->route('coupon');

        return [
            'code' => [
                'required',
                'string',
                'max:64',
                'alpha_dash',
                Rule::unique('coupons', 'code')->ignore($coupon->id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'type' => ['required', Rule::enum(CouponType::class)],
            'value' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'min_subtotal' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'max_discount' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'usage_limit' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'usage_per_customer' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'allows_stacking' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'product_ids' => ['nullable', 'array'],
            'product_ids.*' => ['ulid', 'exists:products,id'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['ulid', 'exists:categories,id'],
            'customer_ids' => ['nullable', 'array'],
            'customer_ids.*' => ['integer', 'exists:customers,id'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'allows_stacking' => $this->boolean('allows_stacking'),
            'is_active' => $this->boolean('is_active'),
            'code' => strtoupper(trim((string) $this->input('code'))),
            'product_ids' => array_values(array_filter((array) $this->input('product_ids', []))),
            'category_ids' => array_values(array_filter((array) $this->input('category_ids', []))),
            'customer_ids' => array_values(array_filter((array) $this->input('customer_ids', []))),
            'starts_at' => $this->filled('starts_at') ? $this->input('starts_at') : null,
            'ends_at' => $this->filled('ends_at') ? $this->input('ends_at') : null,
            'min_subtotal' => $this->filled('min_subtotal') ? $this->input('min_subtotal') : null,
            'max_discount' => $this->filled('max_discount') ? $this->input('max_discount') : null,
            'usage_limit' => $this->filled('usage_limit') ? $this->input('usage_limit') : null,
            'usage_per_customer' => $this->filled('usage_per_customer') ? $this->input('usage_per_customer') : null,
            'value' => $this->filled('value') ? $this->input('value') : '0',
        ]);
    }
}
