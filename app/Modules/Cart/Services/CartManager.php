<?php

namespace App\Modules\Cart\Services;

use App\Core\Support\Money;
use App\Core\Support\Quantity;
use App\Modules\Cart\Contracts\CartManagerContract;
use App\Modules\Cart\Data\CartLine;
use App\Modules\Cart\Data\CartSummary;
use App\Modules\Cart\Exceptions\CartException;
use App\Modules\Cart\Models\Cart;
use App\Modules\Cart\Models\CartItem;
use App\Modules\Catalog\Contracts\StockAvailabilityContract;
use App\Modules\Catalog\Enums\ProductStatus;
use App\Modules\Catalog\Enums\SoldBy;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Customers\Models\Customer;
use App\Modules\Promotions\Contracts\CouponApplicatorContract;
use App\Modules\Promotions\Data\CouponApplicationContext;
use App\Modules\Store\Contracts\StoreSettingsContract;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class CartManager implements CartManagerContract
{
    public const SESSION_TOKEN_KEY = 'mgv.cart.guest_token';

    public function __construct(
        private readonly StockAvailabilityContract $stock,
        private readonly CartCalculator $calculator,
        private readonly CouponApplicatorContract $coupons,
    ) {}

    public function resolve(Request $request): Cart
    {
        $customer = Auth::guard('customer')->user();

        if ($customer instanceof Customer) {
            return Cart::query()->firstOrCreate(
                ['customer_id' => $customer->id],
                [
                    'currency' => $this->currency(),
                    'guest_token_hash' => null,
                ]
            );
        }

        $token = $this->guestToken($request);
        $hash = $this->hashToken($token);

        return Cart::query()->firstOrCreate(
            ['guest_token_hash' => $hash],
            [
                'customer_id' => null,
                'currency' => $this->currency(),
            ]
        );
    }

    public function itemCount(Request $request): int
    {
        $customer = Auth::guard('customer')->user();

        if ($customer instanceof Customer) {
            $cart = Cart::query()->where('customer_id', $customer->id);
        } else {
            $token = $request->hasSession() ? $request->session()->get(self::SESSION_TOKEN_KEY) : null;

            if (! is_string($token) || strlen($token) < 32) {
                return 0;
            }

            $cart = Cart::query()->where('guest_token_hash', $this->hashToken($token));
        }

        $items = CartItem::query()
            ->whereIn('cart_id', $cart->select('id'))
            ->join('products', 'products.id', '=', 'cart_items.product_id')
            ->get(['cart_items.quantity', 'products.sold_by']);

        return (int) $items->sum(fn (CartItem $item): int => $item->getAttribute('sold_by') === SoldBy::Weight->value
            ? 1
            : (int) ceil((float) $item->quantity));
    }

    public function summary(Request $request): CartSummary
    {
        $cart = $this->resolve($request);

        return $this->buildSummary($cart, refresh: true);
    }

    public function add(Request $request, string $variantId, string|int $quantity = 1): CartSummary
    {
        $cart = $this->resolve($request);
        $variant = $this->purchasableVariant($variantId);
        $quantity = $this->normalizeQuantity($variant, $quantity);
        $this->assertStockAllows($variant, $quantity);

        DB::transaction(function () use ($cart, $variant, $quantity) {
            $item = $cart->items()->where('product_variant_id', $variant->id)->first();
            $newQty = Quantity::add($quantity, $item?->quantity ?? 0);
            $this->assertStockAllows($variant, $newQty);

            $payload = $this->snapshot($variant, $newQty);

            if ($item) {
                $item->fill($payload)->save();
            } else {
                $cart->items()->create($payload);
            }
        });

        return $this->buildSummary($cart->fresh(['items.product.primaryImage', 'items.variant']), refresh: true);
    }

    public function update(Request $request, string $itemId, string|int $quantity): CartSummary
    {
        $cart = $this->resolve($request);
        $item = $this->ownedItem($cart, $itemId);

        if (! Quantity::isPositive(Quantity::of($quantity))) {
            $item->delete();

            return $this->buildSummary($cart->fresh(['items.product.primaryImage', 'items.variant']), refresh: true);
        }

        $variant = $this->purchasableVariant($item->product_variant_id);
        $quantity = $this->normalizeQuantity($variant, $quantity);
        $this->assertStockAllows($variant, $quantity);

        $item->fill($this->snapshot($variant, $quantity))->save();

        return $this->buildSummary($cart->fresh(['items.product.primaryImage', 'items.variant']), refresh: true);
    }

    public function remove(Request $request, string $itemId): CartSummary
    {
        $cart = $this->resolve($request);
        $item = $this->ownedItem($cart, $itemId);
        $item->delete();

        return $this->buildSummary($cart->fresh(['items.product.primaryImage', 'items.variant']), refresh: true);
    }

    public function applyCoupon(Request $request, string $code): CartSummary
    {
        $cart = $this->resolve($request);
        $cart = $cart->fresh(['items.product.primaryImage', 'items.product.categories', 'items.variant']) ?? $cart;
        $preview = $this->buildSummary($cart, refresh: true);

        try {
            $quote = $this->coupons->apply(
                $code,
                $preview->subtotal,
                $this->couponContextFromCart($cart)
            );
        } catch (InvalidArgumentException $exception) {
            throw new CartException($exception->getMessage(), 0, $exception);
        }

        $cart->forceFill(['coupon_code' => $quote->code])->save();

        return $this->buildSummary($cart->fresh(['items.product.primaryImage', 'items.product.categories', 'items.variant']), refresh: true);
    }

    public function removeCoupon(Request $request): CartSummary
    {
        $cart = $this->resolve($request);
        $cart->forceFill(['coupon_code' => null])->save();

        return $this->buildSummary($cart->fresh(['items.product.primaryImage', 'items.variant']), refresh: true);
    }

    public function clear(Request $request): CartSummary
    {
        $cart = $this->resolve($request);
        $cart->items()->delete();
        $cart->forceFill(['coupon_code' => null])->save();

        return $this->buildSummary($cart->fresh(['items']), refresh: false);
    }

    public function mergeGuestCartIntoCustomer(Request $request, Customer $customer): void
    {
        $token = $request->session()->get(self::SESSION_TOKEN_KEY);

        if (! is_string($token) || $token === '') {
            return;
        }

        $guestCart = Cart::query()->where('guest_token_hash', $this->hashToken($token))->first();

        if (! $guestCart) {
            return;
        }

        DB::transaction(function () use ($guestCart, $customer) {
            $customerCart = Cart::query()->firstOrCreate(
                ['customer_id' => $customer->id],
                ['currency' => $this->currency(), 'guest_token_hash' => null]
            );

            foreach ($guestCart->items as $guestItem) {
                try {
                    $variant = $this->purchasableVariant($guestItem->product_variant_id);
                    $existing = $customerCart->items()->where('product_variant_id', $variant->id)->first();
                    $quantity = Quantity::add($guestItem->quantity, $existing?->quantity ?? 0);
                    $quantity = $this->clampToStock($variant, $quantity);

                    if (! Quantity::isPositive($quantity)) {
                        continue;
                    }

                    $payload = $this->snapshot($variant, $quantity);

                    if ($existing) {
                        $existing->fill($payload)->save();
                    } else {
                        $customerCart->items()->create($payload);
                    }
                } catch (CartException) {
                    continue;
                }
            }

            if ($customerCart->coupon_code === null && $guestCart->coupon_code) {
                $customerCart->forceFill(['coupon_code' => $guestCart->coupon_code])->save();
            }

            $guestCart->items()->delete();
            $guestCart->delete();
        });

        $request->session()->forget(self::SESSION_TOKEN_KEY);
    }

    private function buildSummary(Cart $cart, bool $refresh): CartSummary
    {
        $cart->loadMissing(['items.product.primaryImage', 'items.product.categories', 'items.variant.product']);

        $messages = [];
        $lines = [];
        $calcLines = [];

        foreach ($cart->items as $item) {
            $variant = $item->variant;
            $product = $item->product ?? $variant?->product;

            if (! $variant || ! $product || $product->trashed() || $product->status !== ProductStatus::Published || ! $variant->is_active) {
                if ($refresh) {
                    $item->delete();
                }
                $messages[] = sprintf('"%s" was removed because it is no longer available.', $item->product_name);

                continue;
            }

            $stock = $this->stock->forVariant($variant);
            $currentPrice = $variant->effectivePrice();
            $priceChanged = ! Money::equals((string) $item->unit_price, $currentPrice);
            $quantity = Quantity::of($item->quantity);
            $warning = null;

            if (! ($stock['available'] ?? false)) {
                if ($refresh) {
                    $item->delete();
                }
                $messages[] = sprintf('"%s" was removed because it is out of stock.', $item->product_name);

                continue;
            }

            $needsPersist = false;

            if ($stock['quantity'] !== null && Quantity::isLessThan($stock['quantity'], $quantity)) {
                $quantity = Quantity::max($variant->soldByWeight() ? '0.001' : '1', $stock['quantity']);
                $warning = sprintf('Quantity for "%s" was reduced to available stock.', $item->product_name);
                $messages[] = $warning;
                $needsPersist = true;
            }

            if ($priceChanged) {
                $messages[] = sprintf('Price for "%s" was updated.', $item->product_name);
                $needsPersist = true;
            }

            if ($refresh && $needsPersist) {
                $item->fill($this->snapshot($variant, $quantity))->save();
            }

            $unitPrice = $currentPrice;
            $lineTotal = Money::multiply($unitPrice, $quantity);
            $categoryIds = $product->relationLoaded('categories')
                ? $product->categories->pluck('id')->map(fn ($id) => (string) $id)->all()
                : $product->categories()->pluck('categories.id')->map(fn ($id) => (string) $id)->all();

            $lines[] = new CartLine(
                id: $item->id,
                productId: $product->id,
                variantId: $variant->id,
                productName: $product->name,
                variantName: $variant->name,
                sku: $variant->sku,
                quantity: $quantity,
                unitPrice: $unitPrice,
                lineTotal: $lineTotal,
                currentUnitPrice: $currentPrice,
                priceChanged: $priceChanged,
                isPurchasable: true,
                stock: [...$stock, 'unit' => $variant->quantityUnit()],
                imageUrl: $product->primaryImage?->url(),
                productSlug: $product->slug,
                warning: $warning,
            );

            $calcLines[] = [
                'unit_price' => $unitPrice,
                'quantity' => $quantity,
                'product_id' => $product->id,
                'category_ids' => $categoryIds,
                'tax_class' => $product->tax_class ?: 'standard',
            ];
        }

        $customer = Auth::guard('customer')->user();
        $totals = $this->calculator->calculate(
            $calcLines,
            $cart->coupon_code,
            $customer ? (string) $customer->id : null
        );

        if ($totals['coupon_error']) {
            $messages[] = $totals['coupon_error'];
            if ($refresh && $cart->coupon_code) {
                $cart->forceFill(['coupon_code' => null])->save();
            }
        }

        $itemCount = Quantity::format(array_reduce(
            $lines,
            fn (string $total, CartLine $line) => Quantity::add($total, $line->quantity),
            Quantity::zero(),
        ));

        return new CartSummary(
            cartId: $cart->id,
            lines: $lines,
            subtotal: $totals['subtotal'],
            discount: $totals['discount'],
            tax: $totals['tax'],
            shipping: $totals['shipping'],
            grandTotal: $totals['grand_total'],
            currency: $cart->currency ?: $this->currency(),
            itemCount: $itemCount,
            coupon: $totals['coupon'],
            messages: array_values(array_unique($messages)),
            taxLabel: $totals['tax_label'],
            shippingLabel: $totals['shipping_label'],
        );
    }

    private function couponContextFromCart(Cart $cart): CouponApplicationContext
    {
        $customer = Auth::guard('customer')->user();
        $lines = [];

        foreach ($cart->items as $item) {
            $product = $item->product;
            if (! $product) {
                continue;
            }

            $unitPrice = $item->variant?->effectivePrice() ?? (string) $item->unit_price;
            $lines[] = [
                'product_id' => (string) $product->id,
                'category_ids' => $product->categories->pluck('id')->map(fn ($id) => (string) $id)->all(),
                'line_total' => Money::multiply($unitPrice, Quantity::of($item->quantity)),
            ];
        }

        return new CouponApplicationContext(
            lines: $lines,
            customerId: $customer ? (string) $customer->id : null,
            existingCouponCodes: [],
        );
    }

    private function purchasableVariant(string $variantId): ProductVariant
    {
        $variant = ProductVariant::query()
            ->with('product')
            ->whereKey($variantId)
            ->first();

        if (! $variant || ! $variant->is_active || ! $variant->product || $variant->product->trashed()) {
            throw new CartException('This product variant is not available.');
        }

        if ($variant->product->status !== ProductStatus::Published) {
            throw new CartException('This product is not available for purchase.');
        }

        $stock = $this->stock->forVariant($variant);

        if (! ($stock['available'] ?? false)) {
            throw new CartException('This product is out of stock.');
        }

        return $variant;
    }

    private function assertStockAllows(ProductVariant $variant, string $quantity): void
    {
        $stock = $this->stock->forVariant($variant);

        if (! ($stock['available'] ?? false)) {
            throw new CartException('This product is out of stock.');
        }

        if ($stock['quantity'] !== null && Quantity::isLessThan($stock['quantity'], $quantity)) {
            throw new CartException('Requested quantity exceeds available stock.');
        }
    }

    private function clampToStock(ProductVariant $variant, string $quantity): string
    {
        $stock = $this->stock->forVariant($variant);

        if (! ($stock['available'] ?? false)) {
            return Quantity::zero();
        }

        if ($stock['quantity'] !== null) {
            return Quantity::min($quantity, Quantity::max('0', $stock['quantity']));
        }

        return $quantity;
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(ProductVariant $variant, string $quantity): array
    {
        $product = $variant->product;

        return [
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'quantity' => $quantity,
            'unit_price' => $variant->effectivePrice(),
            'product_name' => $product->name,
            'variant_name' => $variant->name,
            'sku' => $variant->sku,
        ];
    }

    private function ownedItem(Cart $cart, string $itemId): CartItem
    {
        $item = $cart->items()->whereKey($itemId)->first();

        if (! $item) {
            throw new CartException('Cart item not found.');
        }

        return $item;
    }

    private function normalizeQuantity(ProductVariant $variant, string|int $quantity): string
    {
        try {
            $quantity = $variant->normalizedQuantity($quantity);
        } catch (InvalidArgumentException $exception) {
            throw new CartException($exception->getMessage(), 0, $exception);
        }

        $minimum = $variant->soldByWeight() ? '0.001' : '1';

        if (Quantity::isLessThan($quantity, $minimum)) {
            throw new CartException($variant->soldByWeight()
                ? 'Quantity must be at least 0.001 '.($variant->quantityUnit() ?: 'unit').'.'
                : 'Quantity must be at least 1.');
        }

        if (Quantity::isLessThan('999', $quantity)) {
            throw new CartException('Quantity is too large.');
        }

        return $quantity;
    }

    private function guestToken(Request $request): string
    {
        $header = $request->header('X-Cart-Token');

        if (is_string($header) && strlen($header) >= 32) {
            return $header;
        }

        if ($request->hasSession()) {
            $token = $request->session()->get(self::SESSION_TOKEN_KEY);

            if (is_string($token) && strlen($token) >= 32) {
                return $token;
            }

            $token = Str::random(64);
            $request->session()->put(self::SESSION_TOKEN_KEY, $token);

            return $token;
        }

        return Str::random(64);
    }

    private function hashToken(string $token): string
    {
        return hash_hmac('sha256', $token, (string) config('app.key'));
    }

    private function currency(): string
    {
        try {
            return app(StoreSettingsContract::class)->current()->currency;
        } catch (\Throwable) {
            return (string) config('mgv.store.currency', 'USD');
        }
    }
}
