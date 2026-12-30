<?php

namespace App\Modules\Reports\Services;

use App\Core\Support\Money;
use App\Modules\Reports\Contracts\AnalyticsReportContract;
use App\Modules\Reports\Contracts\ReportExportContract;
use App\Modules\Reports\Support\ReportPeriod;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportCsvService implements ReportExportContract
{
    public function __construct(
        private readonly AnalyticsReportContract $reports,
    ) {}

    public function export(string $report, ReportPeriod $period): StreamedResponse
    {
        $filename = 'mgv-'.$report.'-'.$period->from->format('Ymd').'-'.$period->to->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($report, $period) {
            $handle = fopen('php://output', 'w');
            $this->write($handle, $report, $period);
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @param  resource  $handle
     */
    private function write($handle, string $report, ReportPeriod $period): void
    {
        match ($report) {
            'sales' => $this->writeSales($handle, $period),
            'revenue' => $this->writeRevenue($handle, $period),
            'orders' => $this->writeOrders($handle, $period),
            'products' => $this->writeProducts($handle, $period),
            'customers' => $this->writeCustomers($handle, $period),
            'coupons' => $this->writeCoupons($handle, $period),
            'payments' => $this->writePayments($handle, $period),
            'refunds' => $this->writeRefunds($handle, $period),
            'low-stock' => $this->writeLowStock($handle),
            default => throw new InvalidArgumentException("Unknown report export [{$report}]."),
        };
    }

    /**
     * @param  resource  $handle
     */
    private function writeSales($handle, ReportPeriod $period): void
    {
        $summary = $this->reports->salesSummary($period);
        fputcsv($handle, ['metric', 'value']);
        foreach ($summary as $key => $value) {
            fputcsv($handle, [$key, $key === 'order_count' || $key === 'cancelled_orders' || $key === 'refunded_orders' ? $value : Money::format((string) $value)]);
        }
    }

    /**
     * @param  resource  $handle
     */
    private function writeRevenue($handle, ReportPeriod $period): void
    {
        fputcsv($handle, ['bucket', 'order_count', 'gross_sales', 'discounts', 'refunds', 'net_revenue']);
        foreach ($this->reports->revenueByPeriod($period) as $row) {
            fputcsv($handle, [
                $row->bucket,
                $row->order_count,
                Money::format((string) $row->gross_sales),
                Money::format((string) $row->discounts),
                Money::format((string) $row->refunds),
                Money::format((string) $row->net_revenue),
            ]);
        }
    }

    /**
     * @param  resource  $handle
     */
    private function writeOrders($handle, ReportPeriod $period): void
    {
        fputcsv($handle, ['status', 'label', 'total', 'gross_sales']);
        foreach ($this->reports->ordersByStatus($period) as $row) {
            fputcsv($handle, [$row->status, $row->label, $row->total, Money::format((string) $row->gross_sales)]);
        }
    }

    /**
     * @param  resource  $handle
     */
    private function writeProducts($handle, ReportPeriod $period): void
    {
        fputcsv($handle, ['product_id', 'name', 'sku', 'units_sold', 'gross_revenue', 'order_count']);
        foreach ($this->reports->productPerformance($period, 500) as $row) {
            fputcsv($handle, [
                $row->product_id,
                $row->name,
                $row->sku,
                $row->units_sold,
                Money::format((string) $row->gross_revenue),
                $row->order_count,
            ]);
        }
    }

    /**
     * @param  resource  $handle
     */
    private function writeCustomers($handle, ReportPeriod $period): void
    {
        fputcsv($handle, ['customer_id', 'name', 'email', 'order_count', 'gross_spend', 'last_order_at']);
        foreach ($this->reports->customerPurchaseSummaries($period, 500) as $row) {
            fputcsv($handle, [
                $row->customer_id,
                $row->name,
                $row->email,
                $row->order_count,
                Money::format((string) $row->gross_spend),
                $row->last_order_at,
            ]);
        }
    }

    /**
     * @param  resource  $handle
     */
    private function writeCoupons($handle, ReportPeriod $period): void
    {
        fputcsv($handle, ['coupon_code', 'times_used', 'total_discount', 'gross_sales']);
        foreach ($this->reports->couponUsage($period) as $row) {
            fputcsv($handle, [$row->coupon_code, $row->times_used, Money::format((string) $row->total_discount), Money::format((string) $row->gross_sales)]);
        }
    }

    /**
     * @param  resource  $handle
     */
    private function writePayments($handle, ReportPeriod $period): void
    {
        fputcsv($handle, ['payment_method', 'order_count', 'gross_sales']);
        foreach ($this->reports->paymentMethods($period) as $row) {
            fputcsv($handle, [$row->payment_method, $row->order_count, Money::format((string) $row->gross_sales)]);
        }
    }

    /**
     * @param  resource  $handle
     */
    private function writeRefunds($handle, ReportPeriod $period): void
    {
        fputcsv($handle, ['bucket', 'refund_events', 'order_count', 'refunds']);
        foreach ($this->reports->refunds($period) as $row) {
            fputcsv($handle, [$row->bucket, $row->refund_events, $row->order_count, Money::format((string) $row->refunds)]);
        }
    }

    /**
     * @param  resource  $handle
     */
    private function writeLowStock($handle): void
    {
        fputcsv($handle, ['sku', 'name', 'on_hand', 'reserved', 'available', 'threshold']);
        foreach ($this->reports->lowStockProducts(500) as $row) {
            fputcsv($handle, [
                $row->sku,
                $row->name,
                $row->on_hand,
                $row->reserved,
                $row->available,
                $row->threshold,
            ]);
        }
    }
}
