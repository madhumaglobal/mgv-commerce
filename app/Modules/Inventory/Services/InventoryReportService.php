<?php

namespace App\Modules\Inventory\Services;

use App\Core\Support\Quantity;
use App\Modules\Inventory\Contracts\InventoryLocationResolverContract;
use App\Modules\Inventory\Contracts\InventoryReportContract;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Inventory\Models\InventoryMovement;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class InventoryReportService implements InventoryReportContract
{
    public function __construct(
        private readonly InventoryLocationResolverContract $locations,
        private readonly InventoryPolicy $policy,
    ) {}

    public function summary(?string $locationId = null): array
    {
        $location = $this->locations->find($locationId);
        $threshold = $this->policy->lowStockThreshold();

        $base = InventoryItem::query()->where('inventory_location_id', $location->id);

        $onHand = Quantity::of((string) ((clone $base)->sum('on_hand') ?: 0));
        $reserved = Quantity::of((string) ((clone $base)->sum('reserved') ?: 0));
        $tracked = (int) (clone $base)->count();

        $lowStock = (int) (clone $base)
            ->whereRaw('(on_hand - reserved) > 0')
            ->whereRaw('(on_hand - reserved) <= ?', [$threshold])
            ->count();

        $outOfStock = (int) (clone $base)
            ->whereRaw('(on_hand - reserved) <= 0')
            ->count();

        return [
            'on_hand' => $onHand,
            'reserved' => $reserved,
            'available' => Quantity::max('0', Quantity::subtract($onHand, $reserved)),
            'low_stock' => $lowStock,
            'out_of_stock' => $outOfStock,
            'tracked_skus' => $tracked,
        ];
    }

    public function items(array $filters = [], int $perPage = 25): LengthAwarePaginator
    {
        $location = $this->locations->find($filters['location_id'] ?? null);
        $threshold = $this->policy->lowStockThreshold();
        $status = $filters['status'] ?? null;
        $q = trim((string) ($filters['q'] ?? ''));

        $query = InventoryItem::query()
            ->with(['variant.product:id,name,slug,sold_by,weight_unit', 'location:id,code,name'])
            ->where('inventory_location_id', $location->id);

        if ($q !== '') {
            $query->where(function (Builder $builder) use ($q) {
                $builder->where('sku', 'like', "%{$q}%")
                    ->orWhere('stock_reference', 'like', "%{$q}%")
                    ->orWhereHas('variant.product', fn (Builder $product) => $product->where('name', 'like', "%{$q}%"));
            });
        }

        if ($status === 'low') {
            $query->whereRaw('(on_hand - reserved) > 0')
                ->whereRaw('(on_hand - reserved) <= ?', [$threshold]);
        } elseif ($status === 'out') {
            $query->whereRaw('(on_hand - reserved) <= 0');
        } elseif ($status === 'in_stock') {
            $query->whereRaw('(on_hand - reserved) > ?', [$threshold]);
        }

        return $query
            ->orderBy('sku')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function movements(array $filters = [], int $perPage = 25): LengthAwarePaginator
    {
        $query = InventoryMovement::query()
            ->with(['item:id,sku,product_variant_id', 'item.variant.product:id,sold_by,weight_unit', 'location:id,code,name'])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if (filled($filters['location_id'] ?? null)) {
            $query->where('inventory_location_id', $filters['location_id']);
        }

        if (filled($filters['variant_id'] ?? null)) {
            $query->where('product_variant_id', $filters['variant_id']);
        }

        if (filled($filters['type'] ?? null)) {
            $query->where('type', $filters['type']);
        }

        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $query->where(function (Builder $builder) use ($q) {
                $builder->where('reason', 'like', "%{$q}%")
                    ->orWhere('reference_id', 'like', "%{$q}%")
                    ->orWhere('idempotency_key', 'like', "%{$q}%");
            });
        }

        return $query->paginate($perPage)->withQueryString();
    }

    public function alerts(array $filters = [], int $perPage = 25): LengthAwarePaginator
    {
        $location = $this->locations->find($filters['location_id'] ?? null);
        $threshold = $this->policy->lowStockThreshold();

        return InventoryItem::query()
            ->with(['variant.product:id,name,sold_by,weight_unit', 'location:id,code,name'])
            ->where('inventory_location_id', $location->id)
            ->whereRaw('(on_hand - reserved) <= ?', [$threshold])
            ->orderByRaw('(on_hand - reserved) asc')
            ->orderBy('sku')
            ->paginate($perPage)
            ->withQueryString();
    }
}
