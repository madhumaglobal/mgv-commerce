<?php

namespace App\Modules\Checkout\Http\Requests;

use App\Modules\Payments\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PlaceOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $sameAsBilling = $this->boolean('shipping_same_as_billing', true);

        return [
            'placement_key' => ['required', 'string', 'max:64'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'customer_name' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)->except(PaymentMethod::counter())],
            'shipping_method_id' => ['nullable', 'string', 'max:64'],
            'shipping_same_as_billing' => ['sometimes', 'boolean'],
            'coupon_code' => ['nullable', 'string', 'max:64'],

            'billing.name' => ['required', 'string', 'max:255'],
            'billing.line1' => ['required', 'string', 'max:255'],
            'billing.line2' => ['nullable', 'string', 'max:255'],
            'billing.city' => ['required', 'string', 'max:120'],
            'billing.state' => ['nullable', 'string', 'max:120'],
            'billing.postal_code' => ['required', 'string', 'max:32'],
            'billing.country_code' => ['required', 'string', 'size:2'],

            'shipping.name' => [$sameAsBilling ? 'nullable' : 'required', 'string', 'max:255'],
            'shipping.line1' => [$sameAsBilling ? 'nullable' : 'required', 'string', 'max:255'],
            'shipping.line2' => ['nullable', 'string', 'max:255'],
            'shipping.city' => [$sameAsBilling ? 'nullable' : 'required', 'string', 'max:120'],
            'shipping.state' => ['nullable', 'string', 'max:120'],
            'shipping.postal_code' => [$sameAsBilling ? 'nullable' : 'required', 'string', 'max:32'],
            'shipping.country_code' => [$sameAsBilling ? 'nullable' : 'required', 'string', 'size:2'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'billing.country_code.size' => 'Billing country must be a 2-letter code.',
            'shipping.country_code.size' => 'Shipping country must be a 2-letter code.',
        ];
    }
}
