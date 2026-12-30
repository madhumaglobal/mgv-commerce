<?php

namespace App\Modules\Reports\Services;

use App\Core\Support\Money;
use App\Core\Support\Quantity;
use App\Modules\Catalog\Services\WeightUnitService;
use App\Modules\Inventory\Services\InventoryPolicy;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Reports\Contracts\AnalyticsReportContract;
use App\Modules\Reports\Support\ReportPeriod;
use App\Modules\Reports\Support\ReportQuery;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AnalyticsReportService implements AnalyticsReportContract
{
    public function __construct(
        private readonly InventoryPolicy $inventoryPolicy,
    ) {}

    public function salesSummary(ReportPeriod $period): array
    {
        if (! Schema::hasTable('orders')) {
            return $this->emptySalesSummary();
        }

        $sales = ReportQuery::salesOrders($period)
            ->selectRaw('COUNT(*) as order_count')
            ->selectRaw('COALESCE(SUM(subtotal), 0) as gross_merchandise')
            ->selectRaw('COALESCE(SUM(discount_total), 0) as discounts')
            ->selectRaw('COALESCE(SUM(tax_total), 0) as tax')
            ->selectRaw('COALESCE(SUM(shipping_total), 0) as shipping')
            ->selectRaw('COALESCE(SUM(grand_total), 0) as gross_sales')
            ->first();

        $refunds = $this->refundsTotalForSalesCohort($period);
        $grossSales = ReportQuery::decimal($sales->gross_sales ?? 0);
        $orderCount = (int) ($sales->order_count ?? 0);

        $cancelled = (int) ReportQuery::applyPeriod(DB::table('orders'), $period)
            ->where('status', OrderStatus::Cancelled->value)
            ->count();

        $refundedOrders = (int) ReportQuery::salesOrders($period)
            ->where('status', OrderStatus::Refunded->value)
            ->count();

        return [
            'gross_merchandise' => ReportQuery::decimal($sales->gross_merchandise ?? 0),
            'discounts' => ReportQuery::decimal($sales->discounts ?? 0),
            'tax' => ReportQuery::decimal($sales->tax ?? 0),
            'shipping' => ReportQuery::decimal($sales->shipping ?? 0),
            'gross_sales' => $grossSales,
            'refunds' => $refunds,
            'net_revenue' => Money::subtract($grossSales, $refunds),
            'order_count' => $orderCount,
            'average_order_value' => $orderCount > 0
                ? (string) BigDecimal::of($grossSales)
                    ->dividedBy((string) $orderCount, Money::SCALE, RoundingMode::HalfUp)
                : Money::zero(),
            'cancelled_orders' => $cancelled,
            'refunded_orders' => $refundedOrders,
        ];
    }

    public function revenueByPeriod(ReportPeriod $period): Collection
    {
        if (! Schema::hasTable('orders')) {
            return collect();
        }

        $bucket = ReportQuery::dateBucketExpression($period->granularity);
        $dateColumn = ReportQuery::orderDateColumn();

        $salesRows = ReportQuery::salesOrders($period)
            ->selectRaw("{$bucket} as bucket")
            ->selectRaw('COUNT(*) as order_count')
            ->selectRaw('COALESCE(SUM(grand_total), 0) as gross_sales')
            ->selectRaw('COALESCE(SUM(discount_total), 0) as discounts')
            ->groupBy(DB::raw($bucket))
            ->orderBy('bucket')
            ->get()
            ->keyBy('bucket');

        $refundRows = $this->refundsByBucket($period)->keyBy('bucket');

        $buckets = $salesRows->keys()->merge($refundRows->keys())->unique()->sort()->values();

        return $buckets->map(function (string $bucketKey) use ($salesRows, $refundRows) {
            $sale = $salesRows->get($bucketKey);
            $refund = $refundRows->get($bucketKey);
            $gross = ReportQuery::decimal($sale->gross_sales ?? 0);
            $refunds = ReportQuery::decimal($refund->refunds ?? 0);

            return (object) [
                'bucket' => $bucketKey,
                'order_count' => (int) ($sale->order_count ?? 0),
                'gross_sales' => $gross,
                'discounts' => ReportQuery::decimal($sale->discounts ?? 0),
                'refunds' => $refunds,
                'net_revenue' => Money::subtract($gross, $refunds),
            ];
        });
    }

    public function ordersByStatus(ReportPeriod $period): Collection
    {
        if (! Schema::hasTable('orders')) {
            return collect();
        }

        return ReportQuery::applyPeriod(DB::table('orders'), $period)
            ->select('status', DB::raw('COUNT(*) as total'))
            ->selectRaw('COALESCE(SUM(grand_total), 0) as gross_sales')
            ->groupBy('status')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row) => (object) [
                'status' => (string) $row->status,
                'label' => OrderStatus::tryFrom((string) $row->status)?->label() ?? (string) $row->status,
                'total' => (int) $row->total,
                'gross_sales' => ReportQuery::decimal($row->gross_sales),
            ]);
    }

    public function bestSellingProducts(ReportPeriod $period, int $limit = 25): Collection
    {
        return $this->productPerformance($period, $limit);
    }

    public function productPerformance(ReportPeriod $period, int $limit = 50): Collection
    {
        if (! Schema::hasTable('order_items') || ! Schema::hasTable('orders')) {
            return collect();
        }

        return DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status', '!=', OrderStatus::Cancelled->value)
            ->whereRaw(ReportQuery::orderDateColumn().' >= ?', [$period->from->toDateTimeString()])
            ->whereRaw(ReportQuery::orderDateColumn().' <= ?', [$period->to->toDateTimeString()])
            ->selectRaw('order_items.product_id')
            ->selectRaw('MAX(order_items.name) as name')
            ->selectRaw('MAX(order_items.sku) as sku')
            ->selectRaw('SUM(order_items.quantity) as units_sold')
            ->selectRaw('COALESCE(SUM(order_items.line_total), 0) as gross_revenue')
            ->selectRaw('COUNT(DISTINCT order_items.order_id) as order_count')
            ->groupBy('order_items.product_id')
            ->orderByDesc('units_sold')
            ->limit($limit)
            ->get()
            ->map(fn ($row) => (object) [
                'product_id' => $row->product_id,
                'name' => $row->name ?: ('Product #'.$row->product_id),
                'sku' => $row->sku,
                'units_sold' => (int) $row->units_sold,
                'gross_revenue' => ReportQuery::decimal($row->gross_revenue),
                'order_count' => (int) $row->order_count,
            ]);
    }

    public function lowStockProducts(int $limit = 50): Collection
    {
        if (! Schema::hasTable('inventory_items')) {
            return collect();
        }

        $threshold = $this->inventoryPolicy->lowStockThreshold();

        return DB::table('inventory_items')
            ->leftJoin('product_variants', 'product_variants.id', '=', 'inventory_items.product_variant_id')
            ->leftJoin('products', 'products.id', '=', 'product_variants.product_id')
            ->whereRaw('(inventory_items.on_hand - inventory_items.reserved) <= ?', [$threshold])
            ->orderByRaw('(inventory_items.on_hand - inventory_items.reserved) asc')
            ->limit($limit)
            ->get([
                'inventory_items.id',
                'inventory_items.sku',
                'inventory_items.on_hand',
                'inventory_items.reserved',
                'products.name as product_name',
                'products.sold_by',
                'products.weight_unit',
            ])
            ->map(function ($row) use ($threshold) {
                $available = Quantity::max('0', Quantity::subtract($row->on_hand, $row->reserved));

                return (object) [
                    'id' => $row->id,
                    'sku' => $row->sku,
                    'name' => $row->product_name ?: ($row->sku ?: 'SKU'),
                    'on_hand' => Quantity::of($row->on_hand),
                    'reserved' => Quantity::of($row->reserved),
                    'available' => $available,
                    'quantity' => $available,
                    'sold_by' => $row->sold_by,
                    'weight_unit' => $row->sold_by === 'weight'
                        ? app(WeightUnitService::class)->symbol($row->weight_unit ?: 'kg')
                        : null,
                    'threshold' => $threshold,
                ];
            });
    }

    public function customerSummary(ReportPeriod $period): array
    {
        $newCustomers = Schema::hasTable('customers')
            ? (int) DB::table('customers')
                ->whereNull('deleted_at')
                ->whereBetween('created_at', [$period->from->toDateTimeString(), $period->to->toDateTimeString()])
                ->count()
            : 0;

        $customersWithOrders = Schema::hasTable('orders')
            ? (int) ReportQuery::salesOrders($period)
                ->whereNotNull('customer_id')
                ->selectRaw('COUNT(DISTINCT customer_id) as aggregate')
                ->value('aggregate')
            : 0;

        $guestOrders = Schema::hasTable('orders')
            ? (int) ReportQuery::salesOrders($period)->whereNull('customer_id')->count()
            : 0;

        return [
            'new_customers' => $newCustomers,
            'customers_with_orders' => $customersWithOrders,
            'guest_orders' => $guestOrders,
        ];
    }

    public function customerPurchaseSummaries(ReportPeriod $period, int $limit = 50): Collection
    {
        if (! Schema::hasTable('orders')) {
            return collect();
        }

        return ReportQuery::salesOrders($period)
            ->whereNotNull('orders.customer_id')
            ->leftJoin('customers', 'customers.id', '=', 'orders.customer_id')
            ->selectRaw('orders.customer_id')
            ->selectRaw('MAX(customers.name) as name')
            ->selectRaw('MAX(customers.email) as email')
            ->selectRaw('COUNT(*) as order_count')
            ->selectRaw('COALESCE(SUM(orders.grand_total), 0) as gross_spend')
            ->selectRaw('MAX(COALESCE(orders.placed_at, orders.created_at)) as last_order_at')
            ->groupBy('orders.customer_id')
            ->orderByDesc('gross_spend')
            ->limit($limit)
            ->get()
            ->map(fn ($row) => (object) [
                'customer_id' => $row->customer_id,
                'name' => $row->name ?: 'Customer #'.$row->customer_id,
                'email' => $row->email,
                'order_count' => (int) $row->order_count,
                'gross_spend' => ReportQuery::decimal($row->gross_spend),
                'last_order_at' => $row->last_order_at,
            ]);
    }

    public function newCustomers(ReportPeriod $period, int $limit = 100): Collection
    {
        if (! Schema::hasTable('customers')) {
            return collect();
        }

        return DB::table('customers')
            ->whereNull('deleted_at')
            ->whereBetween('created_at', [$period->from->toDateTimeString(), $period->to->toDateTimeString()])
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get(['id', 'name', 'email', 'created_at', 'last_login_at']);
    }

    public function couponUsage(ReportPeriod $period): Collection
    {
        if (! Schema::hasTable('orders')) {
            return collect();
        }

        return ReportQuery::salesOrders($period)
            ->whereNotNull('coupon_code')
            ->where('coupon_code', '!=', '')
            ->selectRaw('coupon_code')
            ->selectRaw('COUNT(*) as times_used')
            ->selectRaw('COALESCE(SUM(discount_total), 0) as total_discount')
            ->selectRaw('COALESCE(SUM(grand_total), 0) as gross_sales')
            ->groupBy('coupon_code')
            ->orderByDesc('times_used')
            ->get()
            ->map(fn ($row) => (object) [
                'coupon_code' => $row->coupon_code,
                'times_used' => (int) $row->times_used,
                'total_discount' => ReportQuery::decimal($row->total_discount),
                'gross_sales' => ReportQuery::decimal($row->gross_sales),
            ]);
    }

    public function paymentMethods(ReportPeriod $period): Collection
    {
        if (! Schema::hasTable('orders')) {
            return collect();
        }

        return ReportQuery::salesOrders($period)
            ->selectRaw('COALESCE(payment_method, \'unknown\') as payment_method')
            ->selectRaw('COUNT(*) as order_count')
            ->selectRaw('COALESCE(SUM(grand_total), 0) as gross_sales')
            ->groupBy(DB::raw('COALESCE(payment_method, \'unknown\')'))
            ->orderByDesc('order_count')
            ->get()
            ->map(fn ($row) => (object) [
                'payment_method' => (string) $row->payment_method,
                'order_count' => (int) $row->order_count,
                'gross_sales' => ReportQuery::decimal($row->gross_sales),
            ]);
    }

    public function refunds(ReportPeriod $period): Collection
    {
        if (! Schema::hasTable('payments')) {
            return collect();
        }

        $bucket = ReportQuery::dateBucketExpression(
            $period->granularity,
            'COALESCE(payments.updated_at, payments.created_at)'
        );

        return DB::table('payments')
            ->where('refunded_amount', '>', 0)
            ->whereRaw('COALESCE(payments.updated_at, payments.created_at) >= ?', [$period->from->toDateTimeString()])
            ->whereRaw('COALESCE(payments.updated_at, payments.created_at) <= ?', [$period->to->toDateTimeString()])
            ->leftJoin('orders', 'orders.id', '=', 'payments.order_id')
            ->selectRaw("{$bucket} as bucket")
            ->selectRaw('COUNT(*) as refund_events')
            ->selectRaw('COALESCE(SUM(payments.refunded_amount), 0) as refunds')
            ->selectRaw('COUNT(DISTINCT payments.order_id) as order_count')
            ->groupBy(DB::raw($bucket))
            ->orderBy('bucket')
            ->get()
            ->map(fn ($row) => (object) [
                'bucket' => (string) $row->bucket,
                'refund_events' => (int) $row->refund_events,
                'order_count' => (int) $row->order_count,
                'refunds' => ReportQuery::decimal($row->refunds),
            ]);
    }

    public function dashboardWidgets(?ReportPeriod $period = null): array
    {
        $period ??= ReportPeriod::fromRequest([], 30);
        $summary = $this->salesSummary($period);
        $chartPeriod = new ReportPeriod(
            $period->to->copy()->subDays(13)->startOfDay(),
            $period->to->copy()->endOfDay(),
            ReportPeriod::GRANULARITY_DAY,
        );
        $revenue = $this->revenueByPeriod($chartPeriod)->keyBy('bucket');

        $labels = [];
        $gross = [];
        $net = [];
        for ($i = 13; $i >= 0; $i--) {
            $day = $period->to->copy()->subDays($i)->toDateString();
            $labels[] = $period->to->copy()->subDays($i)->format('M j');
            $row = $revenue->get($day);
            $gross[] = (float) ($row->gross_sales ?? 0);
            $net[] = (float) ($row->net_revenue ?? 0);
        }

        return [
            'period' => $period->toArray(),
            'summary' => $summary,
            'sales_chart' => [
                'labels' => $labels,
                'gross' => $gross,
                'net' => $net,
            ],
            'best_selling_products' => $this->bestSellingProducts($period, 5),
            'order_status_summary' => $this->ordersByStatus($period),
            'low_stock_products' => $this->lowStockProducts(8),
            'payment_methods' => $this->paymentMethods($period),
            'customer_summary' => $this->customerSummary($period),
        ];
    }

    private function refundsTotalForSalesCohort(ReportPeriod $period): string
    {
        if (! Schema::hasTable('payments')) {
            return Money::zero();
        }

        $total = DB::table('payments')
            ->join('orders', 'orders.id', '=', 'payments.order_id')
            ->where('orders.status', '!=', OrderStatus::Cancelled->value)
            ->whereRaw(ReportQuery::orderDateColumn().' >= ?', [$period->from->toDateTimeString()])
            ->whereRaw(ReportQuery::orderDateColumn().' <= ?', [$period->to->toDateTimeString()])
            ->sum('payments.refunded_amount');

        return ReportQuery::decimal($total);
    }

    private function refundsByBucket(ReportPeriod $period): Collection
    {
        if (! Schema::hasTable('payments')) {
            return collect();
        }

        $bucket = ReportQuery::dateBucketExpression($period->granularity);

        return DB::table('payments')
            ->join('orders', 'orders.id', '=', 'payments.order_id')
            ->where('orders.status', '!=', OrderStatus::Cancelled->value)
            ->whereRaw(ReportQuery::orderDateColumn().' >= ?', [$period->from->toDateTimeString()])
            ->whereRaw(ReportQuery::orderDateColumn().' <= ?', [$period->to->toDateTimeString()])
            ->selectRaw("{$bucket} as bucket")
            ->selectRaw('COALESCE(SUM(payments.refunded_amount), 0) as refunds')
            ->groupBy(DB::raw($bucket))
            ->get();
    }

    /**
     * @return array<string, mixed>
     */
    private function emptySalesSummary(): array
    {
        return [
            'gross_merchandise' => Money::zero(),
            'discounts' => Money::zero(),
            'tax' => Money::zero(),
            'shipping' => Money::zero(),
            'gross_sales' => Money::zero(),
            'refunds' => Money::zero(),
            'net_revenue' => Money::zero(),
            'order_count' => 0,
            'average_order_value' => Money::zero(),
            'cancelled_orders' => 0,
            'refunded_orders' => 0,
        ];
    }
}
