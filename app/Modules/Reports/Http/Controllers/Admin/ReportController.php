<?php

namespace App\Modules\Reports\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Reports\Contracts\AnalyticsReportContract;
use App\Modules\Reports\Contracts\ReportExportContract;
use App\Modules\Reports\Support\ReportPeriod;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly AnalyticsReportContract $reports,
        private readonly ReportExportContract $exports,
    ) {}

    public function index(Request $request): View
    {
        abort_unless(auth('web')->user()?->can('reports.view'), 403);

        $period = $this->period($request);
        $summary = $this->reports->salesSummary($period);

        return view('admin.reports.index', [
            'period' => $period->toArray(),
            'summary' => $summary,
            'revenue' => $this->reports->revenueByPeriod($period),
            'orderStatuses' => $this->reports->ordersByStatus($period),
            'paymentMethods' => $this->reports->paymentMethods($period),
            'widgets' => $this->reports->dashboardWidgets($period),
            'breadcrumbs' => [['label' => 'Reports']],
        ]);
    }

    public function sales(Request $request): View
    {
        return $this->section($request, 'sales', [
            'summary' => fn (ReportPeriod $period) => $this->reports->salesSummary($period),
            'revenue' => fn (ReportPeriod $period) => $this->reports->revenueByPeriod($period),
        ]);
    }

    public function orders(Request $request): View
    {
        return $this->section($request, 'orders', [
            'statuses' => fn (ReportPeriod $period) => $this->reports->ordersByStatus($period),
            'summary' => fn (ReportPeriod $period) => $this->reports->salesSummary($period),
        ]);
    }

    public function products(Request $request): View
    {
        return $this->section($request, 'products', [
            'products' => fn (ReportPeriod $period) => $this->reports->productPerformance($period),
            'lowStock' => fn (ReportPeriod $period) => $this->reports->lowStockProducts(),
        ]);
    }

    public function customers(Request $request): View
    {
        return $this->section($request, 'customers', [
            'summary' => fn (ReportPeriod $period) => $this->reports->customerSummary($period),
            'purchases' => fn (ReportPeriod $period) => $this->reports->customerPurchaseSummaries($period),
            'newCustomers' => fn (ReportPeriod $period) => $this->reports->newCustomers($period),
        ]);
    }

    public function coupons(Request $request): View
    {
        return $this->section($request, 'coupons', [
            'coupons' => fn (ReportPeriod $period) => $this->reports->couponUsage($period),
        ]);
    }

    public function payments(Request $request): View
    {
        return $this->section($request, 'payments', [
            'methods' => fn (ReportPeriod $period) => $this->reports->paymentMethods($period),
            'refunds' => fn (ReportPeriod $period) => $this->reports->refunds($period),
            'summary' => fn (ReportPeriod $period) => $this->reports->salesSummary($period),
        ]);
    }

    public function export(Request $request, string $report): StreamedResponse
    {
        abort_unless(auth('web')->user()?->can('reports.view'), 403);

        $allowed = ['sales', 'revenue', 'orders', 'products', 'customers', 'coupons', 'payments', 'refunds', 'low-stock'];
        abort_unless(in_array($report, $allowed, true), 404);

        return $this->exports->export($report, $this->period($request));
    }

    /**
     * @param  array<string, callable(ReportPeriod): mixed>  $loaders
     */
    private function section(Request $request, string $section, array $loaders): View
    {
        abort_unless(auth('web')->user()?->can('reports.view'), 403);

        $period = $this->period($request);
        $data = ['period' => $period->toArray(), 'section' => $section];

        foreach ($loaders as $key => $loader) {
            $data[$key] = $loader($period);
        }

        return view('admin.reports.'.$section, $data + [
            'breadcrumbs' => [
                ['label' => 'Reports', 'url' => route('admin.reports.index')],
                ['label' => ucfirst($section)],
            ],
        ]);
    }

    private function period(Request $request): ReportPeriod
    {
        return ReportPeriod::fromRequest([
            'from' => $request->string('from')->toString() ?: null,
            'to' => $request->string('to')->toString() ?: null,
            'granularity' => $request->string('granularity')->toString() ?: ReportPeriod::GRANULARITY_DAY,
        ]);
    }
}
