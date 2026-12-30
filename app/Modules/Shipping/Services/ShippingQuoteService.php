<?php

namespace App\Modules\Shipping\Services;

use App\Core\Support\Money;
use App\Modules\Shipping\Contracts\ShippingEstimateContract;
use App\Modules\Shipping\Data\ShippingEstimate;
use App\Modules\Shipping\Data\ShippingQuoteRequest;
use App\Modules\Shipping\Enums\ShippingMethodType;
use App\Modules\Shipping\Models\ShippingMethod;
use App\Modules\Shipping\Models\ShippingZone;
use App\Modules\Store\Contracts\StoreSettingsContract;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

class ShippingQuoteService implements ShippingEstimateContract
{
    public function estimate(string|ShippingQuoteRequest $taxableSubtotal, ?ShippingQuoteRequest $request = null): ShippingEstimate
    {
        $quote = $this->normalizeRequest($taxableSubtotal, $request);

        if ($quote->forceFreeShipping) {
            return new ShippingEstimate(
                amount: Money::zero(),
                label: 'Free shipping (coupon)',
                available: true,
                methodCode: 'coupon_free_shipping',
                snapshot: [
                    'amount' => Money::zero(),
                    'label' => 'Free shipping (coupon)',
                    'method_code' => 'coupon_free_shipping',
                    'source' => 'coupon',
                    'calculated_at' => now()->toIso8601String(),
                ]
            );
        }

        if (Money::equals(Money::of($quote->subtotal), Money::zero())) {
            return new ShippingEstimate(Money::zero(), 'Shipping', available: true);
        }

        $methods = $this->availableMethods($quote);

        if ($methods === []) {
            return $this->legacyFallback($quote);
        }

        if ($quote->methodId) {
            foreach ($methods as $method) {
                if ($method->methodId === $quote->methodId) {
                    return $method;
                }
            }
        }

        return $methods[0];
    }

    public function availableMethods(ShippingQuoteRequest $request): array
    {
        $country = strtoupper((string) ($request->countryCode ?: $this->defaultCountry()));
        $state = $request->stateCode !== null && $request->stateCode !== ''
            ? strtoupper((string) $request->stateCode)
            : null;

        $zones = ShippingZone::query()
            ->active()
            ->with(['methods.weightRates', 'locations'])
            ->whereHas('locations', function ($query) use ($country, $state) {
                $query->where('country_code', $country)
                    ->where(function ($inner) use ($state) {
                        $inner->whereNull('state_code')->orWhere('state_code', '');
                        if ($state !== null) {
                            $inner->orWhere('state_code', $state);
                        }
                    });
            })
            ->get();

        if ($zones->isEmpty()) {
            $fallback = $this->legacyFallback($request);

            return $fallback->available ? [$fallback] : [];
        }

        $estimates = [];

        foreach ($zones as $zone) {
            foreach ($zone->methods->where('is_active', true) as $method) {
                $estimate = $this->quoteMethod($method, $request);
                if ($estimate !== null) {
                    $estimates[] = $estimate;
                }
            }
        }

        usort($estimates, fn (ShippingEstimate $a, ShippingEstimate $b) => Money::compare($a->amount, $b->amount));

        return array_values($estimates);
    }

    private function quoteMethod(ShippingMethod $method, ShippingQuoteRequest $request): ?ShippingEstimate
    {
        $subtotal = Money::of($request->subtotal);

        if ($method->min_order_amount !== null && Money::isLessThan($subtotal, (string) $method->min_order_amount)) {
            return null;
        }

        if ($method->free_over_amount !== null && Money::isGreaterThanOrEqual($subtotal, (string) $method->free_over_amount)) {
            return $this->methodEstimate($method, Money::zero(), 'Free shipping');
        }

        $amount = match ($method->type) {
            ShippingMethodType::Free => Money::zero(),
            ShippingMethodType::FlatRate => Money::of((string) ($method->flat_amount ?? '0')),
            ShippingMethodType::WeightBased => $this->weightAmount($method, $request->weight),
        };

        return $this->methodEstimate($method, $amount, $method->name);
    }

    private function weightAmount(ShippingMethod $method, string $weight): string
    {
        $weight = Money::of($weight);

        foreach ($method->weightRates as $band) {
            $min = Money::of((string) $band->min_weight);
            $max = $band->max_weight !== null ? Money::of((string) $band->max_weight) : null;
            $inBand = Money::isGreaterThanOrEqual($weight, $min)
                && ($max === null || Money::compare($weight, $max) <= 0);

            if ($inBand) {
                return Money::of((string) $band->amount);
            }
        }

        $perUnit = Money::of((string) ($method->weight_rate_per_unit ?? '0'));

        return (string) BigDecimal::of($weight)
            ->multipliedBy($perUnit)
            ->toScale(Money::SCALE, RoundingMode::HalfUp);
    }

    private function methodEstimate(ShippingMethod $method, string $amount, string $label): ShippingEstimate
    {
        $snapshot = [
            'amount' => $amount,
            'label' => $label,
            'method_id' => $method->id,
            'method_code' => $method->code,
            'method_name' => $method->name,
            'method_type' => $method->type->value,
            'zone_id' => $method->shipping_zone_id,
            'min_order_amount' => $method->min_order_amount,
            'free_over_amount' => $method->free_over_amount,
            'calculated_at' => now()->toIso8601String(),
        ];

        return new ShippingEstimate(
            amount: $amount,
            label: $label,
            available: true,
            methodId: $method->id,
            methodCode: $method->code,
            snapshot: $snapshot,
        );
    }

    private function legacyFallback(ShippingQuoteRequest $request): ShippingEstimate
    {
        $subtotal = Money::of($request->subtotal);
        $rate = Money::of((string) config('mgv.shipping.flat_rate', '5.0000'));
        $freeFrom = config('mgv.shipping.free_from');

        if (is_numeric($freeFrom) || (is_string($freeFrom) && $freeFrom !== '')) {
            if (Money::isGreaterThanOrEqual($subtotal, Money::of((string) $freeFrom))) {
                return new ShippingEstimate(
                    Money::zero(),
                    'Free shipping',
                    available: true,
                    methodCode: 'legacy_free',
                    snapshot: [
                        'amount' => Money::zero(),
                        'label' => 'Free shipping',
                        'method_code' => 'legacy_free',
                        'source' => 'legacy_config',
                        'calculated_at' => now()->toIso8601String(),
                    ]
                );
            }
        }

        try {
            $orders = app(StoreSettingsContract::class)->current()->orders;
            if (isset($orders['flat_shipping_rate']) && is_numeric($orders['flat_shipping_rate'])) {
                $rate = Money::of((string) $orders['flat_shipping_rate']);
            }
        } catch (\Throwable) {
            // Keep config rate.
        }

        return new ShippingEstimate(
            $rate,
            'Flat rate shipping',
            available: true,
            methodCode: 'legacy_flat',
            snapshot: [
                'amount' => $rate,
                'label' => 'Flat rate shipping',
                'method_code' => 'legacy_flat',
                'source' => 'legacy_config',
                'calculated_at' => now()->toIso8601String(),
            ]
        );
    }

    private function normalizeRequest(string|ShippingQuoteRequest $taxableSubtotal, ?ShippingQuoteRequest $request): ShippingQuoteRequest
    {
        if ($taxableSubtotal instanceof ShippingQuoteRequest) {
            return $taxableSubtotal;
        }

        if ($request instanceof ShippingQuoteRequest) {
            return new ShippingQuoteRequest(
                subtotal: $taxableSubtotal,
                countryCode: $request->countryCode,
                stateCode: $request->stateCode,
                weight: $request->weight,
                forceFreeShipping: $request->forceFreeShipping,
                methodId: $request->methodId,
            );
        }

        return new ShippingQuoteRequest(subtotal: $taxableSubtotal);
    }

    private function defaultCountry(): string
    {
        try {
            return strtoupper(app(StoreSettingsContract::class)->current()->country);
        } catch (\Throwable) {
            return strtoupper((string) config('mgv.store.country', 'US'));
        }
    }
}
