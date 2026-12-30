<?php

namespace App\Modules\Reports\Contracts;

use App\Modules\Reports\Support\ReportPeriod;
use Illuminate\Support\Collection;

interface AnalyticsReportContract
{
    /**
     * Financial headline metrics for the period.
     *
     * @return array{
     *     gross_merchandise: string,
     *     discounts: string,
     *     tax: string,
     *     shipping: string,
     *     gross_sales: string,
     *     refunds: string,
     *     net_revenue: string,
     *     order_count: int,
     *     average_order_value: string,
     *     cancelled_orders: int,
     *     refunded_orders: int
     * }
     */
    public function salesSummary(ReportPeriod $period): array;

    /**
     * @return Collection<int, object{bucket: string, order_count: int, gross_sales: string, discounts: string, refunds: string, net_revenue: string}>
     */
    public function revenueByPeriod(ReportPeriod $period): Collection;

    /**
     * @return Collection<int, object>
     */
    public function ordersByStatus(ReportPeriod $period): Collection;

    /**
     * @return Collection<int, object>
     */
    public function bestSellingProducts(ReportPeriod $period, int $limit = 25): Collection;

    /**
     * @return Collection<int, object>
     */
    public function productPerformance(ReportPeriod $period, int $limit = 50): Collection;

    /**
     * @return Collection<int, object>
     */
    public function lowStockProducts(int $limit = 50): Collection;

    /**
     * @return array{new_customers: int, customers_with_orders: int, guest_orders: int}
     */
    public function customerSummary(ReportPeriod $period): array;

    /**
     * @return Collection<int, object>
     */
    public function customerPurchaseSummaries(ReportPeriod $period, int $limit = 50): Collection;

    /**
     * @return Collection<int, object>
     */
    public function newCustomers(ReportPeriod $period, int $limit = 100): Collection;

    /**
     * @return Collection<int, object>
     */
    public function couponUsage(ReportPeriod $period): Collection;

    /**
     * @return Collection<int, object>
     */
    public function paymentMethods(ReportPeriod $period): Collection;

    /**
     * @return Collection<int, object>
     */
    public function refunds(ReportPeriod $period): Collection;

    /**
     * Compact widgets for the admin dashboard (default last 30 days).
     *
     * @return array<string, mixed>
     */
    public function dashboardWidgets(?ReportPeriod $period = null): array;
}
