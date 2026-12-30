<?php

namespace App\Modules\Inventory\Services;

use App\Modules\Inventory\Enums\StockReductionPolicy;
use App\Modules\Inventory\Enums\StockRestorationPolicy;
use App\Modules\Store\Contracts\StoreSettingsContract;

class InventoryPolicy
{
    public function tracksInventory(): bool
    {
        return (bool) ($this->settings()['track_inventory'] ?? true);
    }

    public function allowsBackorders(): bool
    {
        return (bool) ($this->settings()['allow_backorders'] ?? false);
    }

    public function lowStockThreshold(): int
    {
        return (int) ($this->settings()['low_stock_threshold'] ?? 5);
    }

    public function reductionPolicy(): StockReductionPolicy
    {
        $value = (string) ($this->settings()['stock_reduction_policy'] ?? StockReductionPolicy::OnPlace->value);

        return StockReductionPolicy::tryFrom($value) ?? StockReductionPolicy::OnPlace;
    }

    public function restorationPolicy(): StockRestorationPolicy
    {
        $value = (string) ($this->settings()['stock_restoration_policy'] ?? StockRestorationPolicy::OnCancelOrRefund->value);

        return StockRestorationPolicy::tryFrom($value) ?? StockRestorationPolicy::OnCancelOrRefund;
    }

    /**
     * @return array<string, mixed>
     */
    private function settings(): array
    {
        try {
            return app(StoreSettingsContract::class)->current()->inventory ?? [];
        } catch (\Throwable) {
            return [];
        }
    }
}
