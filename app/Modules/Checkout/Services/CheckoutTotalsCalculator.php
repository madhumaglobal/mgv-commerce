<?php

namespace App\Modules\Checkout\Services;

use App\Core\Support\Money;
use App\Modules\Checkout\Contracts\CheckoutTotalsCalculatorContract;
use App\Modules\Checkout\Data\CheckoutTotals;
use App\Modules\Promotions\Contracts\CouponApplicatorContract;
use App\Modules\Promotions\Data\CouponApplicationContext;
use App\Modules\Shipping\Contracts\ShippingEstimateContract;
use App\Modules\Shipping\Data\ShippingQuoteRequest;
use App\Modules\Tax\Contracts\TaxCalculatorContract;
use App\Modules\Tax\Data\TaxAddress;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use InvalidArgumentException;

class CheckoutTotalsCalculator implements CheckoutTotalsCalculatorContract
{
    public function __construct(
        private readonly CouponApplicatorContract $coupons,
        private readonly TaxCalculatorContract $taxes,
        private readonly ShippingEstimateContract $shipping,
    ) {}

    public function calculate(
        array $lines,
        ?string $couponCode = null,
        ?string $customerId = null,
        ?TaxAddress $taxAddress = null,
        ?ShippingQuoteRequest $shippingRequest = null,
    ): CheckoutTotals {
        $subtotal = Money::zero();
        $weight = Money::zero();
        $contextLines = [];
        $taxLines = [];

        foreach ($lines as $line) {
            $lineTotal = Money::multiply($line['unit_price'], $line['quantity']);
            $subtotal = Money::add($subtotal, $lineTotal);
            $weight = Money::add($weight, Money::of($line['weight'] ?? '0'));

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
                    new CouponApplicationContext(lines: $contextLines, customerId: $customerId)
                );
                $discount = $quote->amount;
                $freeShipping = $quote->freeShipping;
                $couponPayload = $quote->toArray();
            } catch (InvalidArgumentException $exception) {
                $couponError = $exception->getMessage();
            }
        }

        $afterDiscount = Money::max(Money::subtract($subtotal, $discount), Money::zero());

        // Allocate discount proportionally across tax lines for class-aware taxation.
        $taxableLines = $this->allocateDiscount($taxLines, $subtotal, $discount);
        $taxBreakdown = $this->taxes->calculate($taxableLines, $taxAddress);

        $shippingQuote = new ShippingQuoteRequest(
            subtotal: $afterDiscount,
            countryCode: $shippingRequest?->countryCode ?? $taxAddress?->countryCode,
            stateCode: $shippingRequest?->stateCode ?? $taxAddress?->stateCode,
            weight: ($shippingRequest && ! Money::equals($shippingRequest->weight, Money::zero()))
                ? $shippingRequest->weight
                : $weight,
            forceFreeShipping: $freeShipping || ($shippingRequest?->forceFreeShipping ?? false),
            methodId: $shippingRequest?->methodId,
        );

        $available = $this->shipping->availableMethods(
            new ShippingQuoteRequest(
                subtotal: $afterDiscount,
                countryCode: $shippingQuote->countryCode,
                stateCode: $shippingQuote->stateCode,
                weight: $shippingQuote->weight,
                forceFreeShipping: false,
            )
        );

        $shippingEstimate = $this->shipping->estimate($shippingQuote);

        // When catalog prices already include tax, do not add the extracted tax again.
        $grandTotal = $taxBreakdown->pricesIncludeTax
            ? Money::add($afterDiscount, $shippingEstimate->amount)
            : Money::add($afterDiscount, $taxBreakdown->total, $shippingEstimate->amount);

        return new CheckoutTotals(
            subtotal: $subtotal,
            discount: $discount,
            tax: $taxBreakdown->total,
            shipping: $shippingEstimate->amount,
            grandTotal: $grandTotal,
            taxBreakdown: $taxBreakdown,
            shippingEstimate: $shippingEstimate,
            availableShippingMethods: $available,
            coupon: $couponPayload,
            couponError: $couponError,
        );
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
