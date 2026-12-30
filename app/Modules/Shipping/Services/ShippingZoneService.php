<?php

namespace App\Modules\Shipping\Services;

use App\Core\Support\Money;
use App\Modules\Shipping\Contracts\ShippingZoneRepositoryContract;
use App\Modules\Shipping\Enums\ShippingMethodType;
use App\Modules\Shipping\Models\ShippingMethod;
use App\Modules\Shipping\Models\ShippingZone;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ShippingZoneService implements ShippingZoneRepositoryContract
{
    public function paginate(?string $search = null, int $perPage = 20): LengthAwarePaginator
    {
        return ShippingZone::query()
            ->withCount(['locations', 'methods'])
            ->when($search, fn ($q) => $q->where('name', 'like', '%'.$search.'%'))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function createZone(array $attributes): ShippingZone
    {
        return DB::transaction(function () use ($attributes) {
            $zone = ShippingZone::query()->create([
                'name' => $attributes['name'],
                'is_active' => (bool) ($attributes['is_active'] ?? true),
            ]);

            $this->syncLocations($zone, $attributes['locations'] ?? []);

            return $zone->fresh(['locations', 'methods']);
        });
    }

    public function updateZone(ShippingZone $zone, array $attributes): ShippingZone
    {
        return DB::transaction(function () use ($zone, $attributes) {
            $zone->fill([
                'name' => $attributes['name'] ?? $zone->name,
                'is_active' => array_key_exists('is_active', $attributes)
                    ? (bool) $attributes['is_active']
                    : $zone->is_active,
            ])->save();

            if (array_key_exists('locations', $attributes)) {
                $this->syncLocations($zone, $attributes['locations'] ?? []);
            }

            return $zone->fresh(['locations', 'methods.weightRates']);
        });
    }

    public function deleteZone(ShippingZone $zone): void
    {
        $zone->delete();
    }

    public function createMethod(ShippingZone $zone, array $attributes): ShippingMethod
    {
        return DB::transaction(function () use ($zone, $attributes) {
            $method = $zone->methods()->create($this->normalizeMethod($attributes));
            $this->syncWeightRates($method, $attributes['weight_rates'] ?? []);

            return $method->fresh('weightRates');
        });
    }

    public function updateMethod(ShippingMethod $method, array $attributes): ShippingMethod
    {
        return DB::transaction(function () use ($method, $attributes) {
            $method->fill($this->normalizeMethod($attributes))->save();
            if (array_key_exists('weight_rates', $attributes)) {
                $this->syncWeightRates($method, $attributes['weight_rates'] ?? []);
            }

            return $method->fresh('weightRates');
        });
    }

    public function deleteMethod(ShippingMethod $method): void
    {
        $method->delete();
    }

    /**
     * @param  list<array{country_code: string, state_code?: string|null}>|list<string>  $locations
     */
    private function syncLocations(ShippingZone $zone, array $locations): void
    {
        $zone->locations()->delete();

        foreach ($locations as $location) {
            if (is_string($location)) {
                [$country, $state] = array_pad(explode(':', $location, 2), 2, null);
            } else {
                $country = $location['country_code'] ?? null;
                $state = $location['state_code'] ?? null;
            }

            $country = strtoupper(trim((string) $country));
            if ($country === '') {
                continue;
            }

            $state = trim((string) $state);
            $zone->locations()->create([
                'country_code' => $country,
                'state_code' => $state !== '' ? strtoupper($state) : null,
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function normalizeMethod(array $attributes): array
    {
        $type = ShippingMethodType::from((string) $attributes['type']);
        $name = (string) $attributes['name'];

        return [
            'name' => $name,
            'code' => Str::slug((string) ($attributes['code'] ?? $name)),
            'type' => $type,
            'flat_amount' => $type === ShippingMethodType::FlatRate
                ? Money::of((string) ($attributes['flat_amount'] ?? '0'))
                : null,
            'free_over_amount' => filled($attributes['free_over_amount'] ?? null)
                ? Money::of((string) $attributes['free_over_amount'])
                : null,
            'min_order_amount' => filled($attributes['min_order_amount'] ?? null)
                ? Money::of((string) $attributes['min_order_amount'])
                : null,
            'weight_rate_per_unit' => $type === ShippingMethodType::WeightBased
                ? Money::of((string) ($attributes['weight_rate_per_unit'] ?? '0'))
                : null,
            'is_active' => (bool) ($attributes['is_active'] ?? true),
            'sort_order' => (int) ($attributes['sort_order'] ?? 0),
        ];
    }

    /**
     * @param  list<array{min_weight: mixed, max_weight?: mixed, amount: mixed}>  $rates
     */
    private function syncWeightRates(ShippingMethod $method, array $rates): void
    {
        $method->weightRates()->delete();

        foreach ($rates as $rate) {
            if (! isset($rate['amount'])) {
                continue;
            }

            $method->weightRates()->create([
                'min_weight' => Money::of((string) ($rate['min_weight'] ?? '0')),
                'max_weight' => filled($rate['max_weight'] ?? null)
                    ? Money::of((string) $rate['max_weight'])
                    : null,
                'amount' => Money::of((string) $rate['amount']),
            ]);
        }
    }
}
