<?php

namespace App\Modules\Tax\Services;

use App\Core\Support\Money;
use App\Modules\Store\Contracts\StoreSettingsContract;
use App\Modules\Tax\Contracts\TaxCalculatorContract;
use App\Modules\Tax\Data\TaxAddress;
use App\Modules\Tax\Data\TaxBreakdown;
use App\Modules\Tax\Data\TaxLineResult;
use App\Modules\Tax\Models\TaxClass;
use App\Modules\Tax\Models\TaxRate;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Collection;

class TaxCalculator implements TaxCalculatorContract
{
    public function calculate(array $lines, ?TaxAddress $address = null): TaxBreakdown
    {
        $settings = $this->taxSettings();
        $label = (string) ($settings['tax_label'] ?? 'Tax');
        $enabled = (bool) ($settings['tax_enabled'] ?? false);
        $pricesIncludeTax = (bool) ($settings['prices_include_tax'] ?? false);

        if (! $enabled || $lines === []) {
            return new TaxBreakdown(Money::zero(), [], $pricesIncludeTax, $label, $enabled);
        }

        $address ??= $this->defaultAddress();
        $country = strtoupper((string) ($address->countryCode ?: ''));
        $state = $address->stateCode !== null && $address->stateCode !== ''
            ? strtoupper((string) $address->stateCode)
            : null;

        $grouped = [];
        foreach ($lines as $line) {
            $class = $this->normalizeTaxClass($line['tax_class'] ?? null);
            $amount = Money::of($line['taxable_amount']);
            $grouped[$class] = Money::add($grouped[$class] ?? Money::zero(), $amount);
        }

        $results = [];
        $total = Money::zero();

        foreach ($grouped as $classCode => $taxable) {
            if (Money::equals($taxable, Money::zero())) {
                continue;
            }

            $resolved = $this->resolveRate($classCode, $country, $state, $settings);
            $rate = $resolved['rate'];
            $taxAmount = $pricesIncludeTax
                ? $this->extractInclusiveTax($taxable, $rate)
                : Money::percentOf($taxable, $rate);

            $lineResult = new TaxLineResult(
                taxClassCode: $classCode,
                label: $resolved['label'],
                rate: Money::of($rate),
                taxableAmount: $taxable,
                taxAmount: $taxAmount,
                countryCode: $country !== '' ? $country : null,
                stateCode: $state,
                taxRateId: $resolved['rate_id'],
            );

            $results[] = $lineResult;
            $total = Money::add($total, $taxAmount);
        }

        return new TaxBreakdown($total, $results, $pricesIncludeTax, $label, true);
    }

    /**
     * @return array{rate: string, label: string, rate_id: string|null}
     */
    private function resolveRate(string $classCode, string $country, ?string $state, array $settings): array
    {
        $fallbackRate = Money::of((string) ($settings['default_tax_rate'] ?? '0'));
        $fallbackLabel = (string) ($settings['tax_label'] ?? 'Tax');

        if ($country === '') {
            return ['rate' => $fallbackRate, 'label' => $fallbackLabel, 'rate_id' => null];
        }

        $class = TaxClass::query()->active()->where('code', $classCode)->first();

        if (! $class) {
            // Unknown class falls back to "standard" then store default.
            $class = TaxClass::query()->active()->where('code', 'standard')->first();
        }

        if (! $class) {
            return ['rate' => $fallbackRate, 'label' => $fallbackLabel, 'rate_id' => null];
        }

        /** @var Collection<int, TaxRate> $rates */
        $rates = TaxRate::query()
            ->active()
            ->where('tax_class_id', $class->id)
            ->where('country_code', $country)
            ->orderByDesc('priority')
            ->orderByDesc('id')
            ->get();

        $match = null;
        if ($state !== null) {
            $match = $rates->first(fn (TaxRate $rate) => strtoupper((string) $rate->state_code) === $state);
        }

        $match ??= $rates->first(fn (TaxRate $rate) => $rate->state_code === null || $rate->state_code === '');

        if (! $match) {
            return [
                'rate' => $fallbackRate,
                'label' => $class->name.' · '.$fallbackLabel,
                'rate_id' => null,
            ];
        }

        return [
            'rate' => Money::of((string) $match->rate),
            'label' => $match->name,
            'rate_id' => $match->id,
        ];
    }

    private function extractInclusiveTax(string $taxable, string $rate): string
    {
        if (! is_numeric($rate) || Money::equals(Money::of($rate), Money::zero())) {
            return Money::zero();
        }

        return Money::of(
            (string) BigDecimal::of(Money::of($taxable))
                ->multipliedBy($rate)
                ->dividedBy(BigDecimal::of('100')->plus($rate), Money::SCALE, RoundingMode::HalfUp)
        );
    }

    private function normalizeTaxClass(?string $taxClass): string
    {
        $code = strtolower(trim((string) $taxClass));

        return $code !== '' ? $code : 'standard';
    }

    /**
     * @return array<string, mixed>
     */
    private function taxSettings(): array
    {
        try {
            return app(StoreSettingsContract::class)->current()->tax;
        } catch (\Throwable) {
            return [
                'tax_enabled' => false,
                'prices_include_tax' => false,
                'default_tax_rate' => 0,
                'tax_label' => 'Tax',
            ];
        }
    }

    private function defaultAddress(): TaxAddress
    {
        try {
            $store = app(StoreSettingsContract::class)->current();

            return new TaxAddress($store->country, null);
        } catch (\Throwable) {
            return new TaxAddress((string) config('mgv.store.country', 'US'), null);
        }
    }
}
