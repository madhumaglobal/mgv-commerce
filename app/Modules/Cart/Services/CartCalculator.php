<?php

namespace App\Modules\Cart\Services;

use App\Core\Support\Money;
use App\Modules\Promotions\Contracts\CouponApplicatorContract;
use App\Modules\Promotions\Data\CouponApplicationContext;
use App\Modules\Shipping\Contracts\ShippingEstimateContract;
use App\Modules\Shipping\Data\ShippingQuoteRequest;
use App\Modules\Tax\Contracts\TaxCalculatorContract;
use App\Modules\Tax\Data\TaxAddress;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use InvalidArgumentException;

class CartCalculator
{
    public function __construct(
        private readonly CouponApplicatorContract $coupons,
        private readonly ShippingEstimateContract $shipping,
        private readonly TaxCalculatorContract $taxes,
    ) {}

    /**
     * @param  list<array{unit_price: string, quantity: string|int, product_id?: string, category_ids?: list<string>, tax_class?: string|null}>  $lines
     * @return array{
     *   subtotal: string,
     *   discount: string,
     *   tax: string,
     *   shipping: string,
     *   grand_total: string,
     *   coupon: array{code: string, label: string, amount: string, type: string, free_shipping: bool}|null,
     *   tax_label: string,
     *   shipping_label: string,
     *   coupon_error: string|null,
     *   tax_breakdown: array<string, mixed>
     * }
     */
    public function calculate(
        array $lines,
        ?string $couponCode,
        ?string $customerId = null,
        ?TaxAddress $taxAddress = null,
        ?ShippingQuoteRequest $shippingRequest = null,
    ): array {
        $subtotal = Money::zero();
        $contextLines = [];
        $taxLines = [];

        foreach ($lines as $line) {
            $lineTotal = Money::multiply($line['unit_price'], $line['quantity']);
            $subtotal = Money::add($subtotal, $lineTotal);

            if (isset($line['product_id'])) {
                $contextLines[] = [
                    'product_id' => (string) $line['product_id'],
                    'category_ids' => array_map('strval', $line['category_ids'] ?? []),
                    'line_total' => $lineTotal,
                ];
            }

            $taxLines[] = [
                'taxable_amount' => $lineTotal,
                'tax_class' => $line['tax_class'] ?? 'standard',
            ];
        }

        $discount = Money::zero();
        $couponPayload = null;
        $couponError = null;
        $freeShipping = false;

        if (filled($couponCode)) {
            try {
                $quote = $this->coupons->apply(
                    (string) $couponCode,
                    $subtotal,
                    new CouponApplicationContext(
                        lines: $contextLines,
                        customerId: $customerId,
                    )
                );
                $discount = $quote->amount;
                $freeShipping = $quote->freeShipping;
                $couponPayload = $quote->toArray();
            } catch (InvalidArgumentException $exception) {
                $couponError = $exception->getMessage();
            }
        }

        $afterDiscount = Money::max(Money::subtract($subtotal, $discount), Money::zero());

        $taxableLines = $this->allocateDiscount($taxLines, $subtotal, $discount);
        $taxBreakdown = $this->taxes->calculate($taxableLines, $taxAddress);

        $quoteRequest = $shippingRequest ?? new ShippingQuoteRequest(
            subtotal: $afterDiscount,
            countryCode: $taxAddress?->countryCode,
            stateCode: $taxAddress?->stateCode,
            forceFreeShipping: $freeShipping,
        );

        if ($shippingRequest) {
            $quoteRequest = new ShippingQuoteRequest(
                subtotal: $afterDiscount,
                countryCode: $shippingRequest->countryCode ?? $taxAddress?->countryCode,
                stateCode: $shippingRequest->stateCode ?? $taxAddress?->stateCode,
                weight: $shippingRequest->weight,
                forceFreeShipping: $freeShipping || $shippingRequest->forceFreeShipping,
                methodId: $shippingRequest->methodId,
            );
        } elseif ($freeShipping) {
            $quoteRequest = new ShippingQuoteRequest(
                subtotal: $afterDiscount,
                forceFreeShipping: true,
            );
        }

        $shippingEstimate = $this->shipping->estimate($quoteRequest);

        // When catalog prices already include tax, do not add the extracted tax again.
        $grandTotal = $taxBreakdown->pricesIncludeTax
            ? Money::add($afterDiscount, $shippingEstimate->amount)
            : Money::add($afterDiscount, $taxBreakdown->total, $shippingEstimate->amount);

        return [
            'subtotal' => $subtotal,
            'discount' => $discount,
            'tax' => $taxBreakdown->total,
            'shipping' => $shippingEstimate->amount,
            'grand_total' => $grandTotal,
            'coupon' => $couponPayload,
            'tax_label' => $taxBreakdown->label,
            'shipping_label' => $shippingEstimate->label,
            'coupon_error' => $couponError,
            'tax_breakdown' => $taxBreakdown->toSnapshot(),
        ];
    }

    /**
     * @param  list<array{taxable_amount: string, tax_class?: string|null}>  $taxLines
     * @return list<array{taxable_amount: string, tax_class?: string|null}>
     */
    private function allocateDiscount(array $taxLines, string $subtotal, string $discount): array
    {
        if (Money::equals($discount, Money::zero()) || Money::equals($subtotal, Money::zero())) {
            return $taxLines;
        }

        $remainingDiscount = $discount;
        $count = count($taxLines);
        $allocated = [];

        foreach ($taxLines as $index => $line) {
            if ($index === $count - 1) {
                $share = $remainingDiscount;
            } else {
                $share = Money::of(
                    (string) BigDecimal::of(Money::of($line['taxable_amount']))
                        ->multipliedBy($discount)
                        ->dividedBy($subtotal, Money::SCALE, RoundingMode::HalfUp)
                );
                $remainingDiscount = Money::max(Money::subtract($remainingDiscount, $share), Money::zero());
            }

            $allocated[] = [
                'taxable_amount' => Money::max(Money::subtract($line['taxable_amount'], $share), Money::zero()),
                'tax_class' => $line['tax_class'] ?? 'standard',
            ];
        }

        return $allocated;
    }
}
