<?php

namespace App\Modules\Promotions\Services;

use App\Core\Support\Money;
use App\Modules\Promotions\Contracts\CouponRepositoryContract;
use App\Modules\Promotions\Enums\CouponType;
use App\Modules\Promotions\Models\Coupon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CouponService implements CouponRepositoryContract
{
    public function paginate(?string $search = null, ?string $status = null, int $perPage = 20): LengthAwarePaginator
    {
        return Coupon::query()
            ->withCount([
                'usages as redeemed_usages_count' => fn ($q) => $q->where('status', 'redeemed'),
            ])
            ->when($search, function ($query) use ($search) {
                $term = '%'.$search.'%';
                $query->where(function ($inner) use ($term) {
                    $inner->where('code', 'like', $term)
                        ->orWhere('name', 'like', $term)
                        ->orWhere('description', 'like', $term);
                });
            })
            ->when($status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function find(string $id): ?Coupon
    {
        return Coupon::query()
            ->with(['products:id,name', 'categories:id,name', 'customers:id,name,email'])
            ->find($id);
    }

    public function create(array $attributes): Coupon
    {
        return DB::transaction(function () use ($attributes) {
            [$payload, $productIds, $categoryIds, $customerIds] = $this->normalize($attributes);

            $coupon = Coupon::query()->create($payload);
            $this->syncRestrictions($coupon, $productIds, $categoryIds, $customerIds);

            return $coupon->fresh(['products', 'categories', 'customers']);
        });
    }

    public function update(Coupon $coupon, array $attributes): Coupon
    {
        return DB::transaction(function () use ($coupon, $attributes) {
            [$payload, $productIds, $categoryIds, $customerIds] = $this->normalize($attributes, $coupon);

            $coupon->fill($payload)->save();
            $this->syncRestrictions($coupon, $productIds, $categoryIds, $customerIds);

            return $coupon->fresh(['products', 'categories', 'customers']);
        });
    }

    public function delete(Coupon $coupon): void
    {
        $coupon->delete();
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array{0: array<string, mixed>, 1: list<string>, 2: list<string>, 3: list<int|string>}
     */
    private function normalize(array $attributes, ?Coupon $existing = null): array
    {
        $type = CouponType::tryFrom((string) ($attributes['type'] ?? $existing?->type?->value ?? ''))
            ?? throw ValidationException::withMessages(['type' => 'Invalid coupon type.']);

        $code = strtoupper(trim((string) ($attributes['code'] ?? $existing?->code ?? '')));

        if ($code === '') {
            throw ValidationException::withMessages(['code' => 'Coupon code is required.']);
        }

        $value = $type === CouponType::FreeShipping
            ? Money::zero()
            : Money::of((string) ($attributes['value'] ?? $existing?->value ?? '0'));

        if ($type->requiresValue() && Money::equals($value, Money::zero())) {
            throw ValidationException::withMessages(['value' => 'Discount value is required for this coupon type.']);
        }

        if ($type === CouponType::Percentage && Money::compare($value, '100.0000') > 0) {
            throw ValidationException::withMessages(['value' => 'Percentage value must be 100 or less.']);
        }

        $payload = [
            'code' => $code,
            'name' => (string) ($attributes['name'] ?? $existing?->name ?? ''),
            'description' => $attributes['description'] ?? null,
            'type' => $type,
            'value' => $value,
            'min_subtotal' => filled($attributes['min_subtotal'] ?? null)
                ? Money::of((string) $attributes['min_subtotal'])
                : null,
            'max_discount' => filled($attributes['max_discount'] ?? null)
                ? Money::of((string) $attributes['max_discount'])
                : null,
            'usage_limit' => filled($attributes['usage_limit'] ?? null)
                ? (int) $attributes['usage_limit']
                : null,
            'usage_per_customer' => filled($attributes['usage_per_customer'] ?? null)
                ? (int) $attributes['usage_per_customer']
                : null,
            'allows_stacking' => (bool) ($attributes['allows_stacking'] ?? false),
            'is_active' => (bool) ($attributes['is_active'] ?? true),
            'starts_at' => $attributes['starts_at'] ?? null,
            'ends_at' => $attributes['ends_at'] ?? null,
        ];

        if ($payload['name'] === '') {
            throw ValidationException::withMessages(['name' => 'Coupon name is required.']);
        }

        $productIds = array_values(array_filter(array_map('strval', (array) ($attributes['product_ids'] ?? []))));
        $categoryIds = array_values(array_filter(array_map('strval', (array) ($attributes['category_ids'] ?? []))));
        $customerIds = array_values(array_filter((array) ($attributes['customer_ids'] ?? [])));

        return [$payload, $productIds, $categoryIds, $customerIds];
    }

    /**
     * @param  list<string>  $productIds
     * @param  list<string>  $categoryIds
     * @param  list<int|string>  $customerIds
     */
    private function syncRestrictions(Coupon $coupon, array $productIds, array $categoryIds, array $customerIds): void
    {
        $coupon->products()->sync($productIds);
        $coupon->categories()->sync($categoryIds);
        $coupon->customers()->sync($customerIds);
    }
}
