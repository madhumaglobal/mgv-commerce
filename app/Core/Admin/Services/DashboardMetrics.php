<?php

namespace App\Core\Admin\Services;

use App\Modules\Customers\Models\Customer;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Reports\Contracts\AnalyticsReportContract;
use App\Modules\Reports\Support\ReportPeriod;
use App\Modules\Store\Contracts\StoreSettingsContract;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Aggregates dashboard metrics from real database tables only.
 * Financial widgets prefer the Reports module (aggregate queries + cancel/refund rules).
 */
class DashboardMetrics
{
    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        $ordersAvailable = Schema::hasTable('orders');
        $productsAvailable = Schema::hasTable('products');
        $inventoryAvailable = Schema::hasTable('inventory_items');
        $period = ReportPeriod::fromRequest([], 30);

        $widgets = [];
        try {
            $widgets = app(AnalyticsReportContract::class)->dashboardWidgets($period);
        } catch (\Throwable) {
            $widgets = [];
        }

        $summary = $widgets['summary'] ?? [
            'gross_sales' => '0.0000',
            'net_revenue' => '0.0000',
            'order_count' => 0,
            'average_order_value' => '0.0000',
        ];

        $pendingOrders = $ordersAvailable && Schema::hasColumn('orders', 'status')
            ? (int) DB::table('orders')->whereIn('status', [
                OrderStatus::Pending->value,
                OrderStatus::Processing->value,
                OrderStatus::OnHold->value,
            ])->count()
            : 0;

        $totalCustomers = Schema::hasTable('customers')
            ? (int) Customer::query()->count()
            : 0;

        $chart = $widgets['sales_chart'] ?? ['labels' => [], 'gross' => [], 'net' => []];

        return [
            'total_sales' => (float) ($summary['gross_sales'] ?? 0),
            'net_revenue' => (float) ($summary['net_revenue'] ?? 0),
            'total_orders' => (int) ($summary['order_count'] ?? 0),
            'pending_orders' => $pendingOrders,
            'total_customers' => $totalCustomers,
            'average_order_value' => (float) ($summary['average_order_value'] ?? 0),
            'best_selling_products' => collect($widgets['best_selling_products'] ?? []),
            'recent_orders' => $this->recentOrders($ordersAvailable),
            'low_stock_products' => collect($widgets['low_stock_products'] ?? []),
            'sales_chart' => [
                'labels' => $chart['labels'] ?? [],
                'values' => $chart['gross'] ?? [],
                'net' => $chart['net'] ?? [],
            ],
            'order_status_summary' => collect($widgets['order_status_summary'] ?? []),
            'availability' => [
                'orders' => $ordersAvailable,
                'products' => $productsAvailable,
                'inventory' => $inventoryAvailable,
                'customers' => Schema::hasTable('customers'),
            ],
            'currency' => $this->storeCurrency(),
            'currency_symbol' => $this->storeCurrencySymbol(),
            'generated_at' => now(),
            'reports_period' => $period->toArray(),
        ];
    }

    private function storeCurrency(): string
    {
        try {
            return app(StoreSettingsContract::class)->current()->currency;
        } catch (\Throwable) {
            return (string) config('mgv.store.currency', 'USD');
        }
    }

    private function storeCurrencySymbol(): string
    {
        try {
            return app(StoreSettingsContract::class)->current()->currencySymbol;
        } catch (\Throwable) {
            return (string) config('mgv.store.currency_symbol', '$');
        }
    }

    /**
     * @return Collection<int, object>
     */
    private function recentOrders(bool $ordersAvailable): Collection
    {
        if (! $ordersAvailable) {
            return collect();
        }

        return DB::table('orders')
            ->orderByDesc(DB::raw('COALESCE(placed_at, created_at)'))
            ->limit(8)
            ->get();
    }
}
