<?php

namespace App\Modules\Cart\Contracts;

use App\Modules\Cart\Data\CartSummary;
use App\Modules\Cart\Models\Cart;
use App\Modules\Customers\Models\Customer;
use Illuminate\Http\Request;

interface CartManagerContract
{
    public function resolve(Request $request): Cart;

    /**
     * Number of cart lines, counting weighed items as one each. Never creates a cart.
     */
    public function itemCount(Request $request): int;

    public function summary(Request $request): CartSummary;

    public function add(Request $request, string $variantId, string|int $quantity = 1): CartSummary;

    public function update(Request $request, string $itemId, string|int $quantity): CartSummary;

    public function remove(Request $request, string $itemId): CartSummary;

    public function applyCoupon(Request $request, string $code): CartSummary;

    public function removeCoupon(Request $request): CartSummary;

    public function clear(Request $request): CartSummary;

    public function mergeGuestCartIntoCustomer(Request $request, Customer $customer): void;
}
