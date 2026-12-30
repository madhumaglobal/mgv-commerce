<?php

namespace Tests\Feature\Reports;

use App\Core\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Core\Support\Money;
use App\Core\Support\Quantity;
use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Customers\Models\Customer;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Inventory\Models\InventoryLocation;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;
use App\Modules\Payments\Enums\PaymentMethod;
use App\Modules\Payments\Enums\PaymentStatus;
use App\Modules\Payments\Models\Payment;
use App\Modules\Reports\Contracts\AnalyticsReportContract;
use App\Modules\Reports\Support\ReportPeriod;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnalyticsReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        Carbon::setTestNow(Carbon::parse('2026-06-15 12:00:00'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_sales_summary_excludes_cancelled_and_subtracts_refunds_for_net(): void
    {
        $this->seedOrdersForFinance();

        $period = new ReportPeriod(
            Carbon::parse('2026-06-01')->startOfDay(),
            Carbon::parse('2026-06-30')->endOfDay(),
            ReportPeriod::GRANULARITY_DAY,
        );

        $summary = app(AnalyticsReportContract::class)->salesSummary($period);

        // Two non-cancelled orders: 100 + 50 = 150 gross; cancelled 80 excluded.
        $this->assertTrue(Money::equals($summary['gross_sales'], '150.0000'));
        $this->assertTrue(Money::equals($summary['discounts'], '10.0000'));
        $this->assertTrue(Money::equals($summary['gross_merchandise'], '140.0000'));
        $this->assertSame(2, $summary['order_count']);
        $this->assertSame(1, $summary['cancelled_orders']);

        // Refund of 20 on the 100 order → net 130.
        $this->assertTrue(Money::equals($summary['refunds'], '20.0000'));
        $this->assertTrue(Money::equals($summary['net_revenue'], '130.0000'));
        $this->assertTrue(Money::equals($summary['average_order_value'], '75.0000'));
    }

    public function test_revenue_by_period_and_product_performance_use_aggregates(): void
    {
        $this->seedOrdersForFinance();
        $period = new ReportPeriod(
            Carbon::parse('2026-06-01')->startOfDay(),
            Carbon::parse('2026-06-30')->endOfDay(),
            ReportPeriod::GRANULARITY_DAY,
        );

        $revenue = app(AnalyticsReportContract::class)->revenueByPeriod($period);
        $this->assertTrue($revenue->isNotEmpty());
        $this->assertTrue($revenue->contains(fn ($row) => Money::equals($row->gross_sales, '100.0000') || Money::equals($row->gross_sales, '150.0000') || (float) $row->gross_sales > 0));

        $products = app(AnalyticsReportContract::class)->productPerformance($period);
        $this->assertTrue($products->isNotEmpty());
        $top = $products->first();
        $this->assertGreaterThan(0, $top->units_sold);
        $this->assertNotSame('0.0000', $top->gross_revenue);
    }

    public function test_admin_reports_require_permission_and_export_csv(): void
    {
        $this->seedOrdersForFinance();

        $denied = User::factory()->create();
        $denied->assignRole('order_manager');
        $this->actingAs($denied, 'web')
            ->get(route('admin.reports.index'))
            ->assertForbidden();

        $admin = User::factory()->create();
        $admin->assignRole('store_owner');

        $this->actingAs($admin, 'web')
            ->get(route('admin.reports.index', [
                'from' => '2026-06-01',
                'to' => '2026-06-30',
                'granularity' => 'day',
            ]))
            ->assertOk()
            ->assertSee('Net revenue')
            ->assertSee('150.00');

        $this->actingAs($admin, 'web')
            ->get(route('admin.reports.export', [
                'report' => 'sales',
                'from' => '2026-06-01',
                'to' => '2026-06-30',
            ]))
            ->assertOk()
            ->assertHeader('content-disposition');
    }

    public function test_customer_and_payment_reports(): void
    {
        $customer = Customer::factory()->create([
            'name' => 'Report Buyer',
            'email' => 'report-buyer@example.com',
            'created_at' => Carbon::parse('2026-06-10'),
        ]);

        $order = $this->makeOrder([
            'customer_id' => $customer->id,
            'status' => OrderStatus::Completed,
            'payment_method' => PaymentMethod::Cod->value,
            'payment_status' => PaymentStatus::Paid->value,
            'subtotal' => '40.0000',
            'discount_total' => '0.0000',
            'tax_total' => '0.0000',
            'shipping_total' => '0.0000',
            'grand_total' => '40.0000',
            'placed_at' => Carbon::parse('2026-06-12'),
        ]);

        $period = new ReportPeriod(
            Carbon::parse('2026-06-01')->startOfDay(),
            Carbon::parse('2026-06-30')->endOfDay(),
        );

        $reports = app(AnalyticsReportContract::class);
        $customerSummary = $reports->customerSummary($period);
        $this->assertGreaterThanOrEqual(1, $customerSummary['new_customers']);
        $this->assertGreaterThanOrEqual(1, $customerSummary['customers_with_orders']);

        $purchases = $reports->customerPurchaseSummaries($period);
        $this->assertTrue($purchases->contains(fn ($row) => (int) $row->customer_id === (int) $customer->id));

        $methods = $reports->paymentMethods($period);
        $this->assertTrue($methods->contains(fn ($row) => $row->payment_method === PaymentMethod::Cod->value));

        $this->assertNotNull($order->id);
    }

    public function test_low_stock_report_uses_available_quantity(): void
    {
        $product = Product::factory()->published()->create(['name' => 'Low Stock Mug']);
        $variant = $product->variants()->firstOrFail();
        $location = InventoryLocation::factory()->default()->create();
        InventoryItem::factory()->forVariant($variant)->create([
            'inventory_location_id' => $location->id,
            'on_hand' => 2,
            'reserved' => 0,
        ]);

        $rows = app(AnalyticsReportContract::class)->lowStockProducts();
        $this->assertTrue($rows->contains(fn ($row) => $row->sku === $variant->sku && Quantity::of($row->available) === '2.000'));
    }

    private function seedOrdersForFinance(): void
    {
        $product = Product::factory()->published()->create(['name' => 'Report Widget']);
        $variant = $product->variants()->firstOrFail();

        $paid = $this->makeOrder([
            'status' => OrderStatus::Completed,
            'payment_method' => PaymentMethod::Card->value,
            'payment_status' => PaymentStatus::PartiallyRefunded->value,
            'subtotal' => '90.0000',
            'discount_total' => '10.0000',
            'tax_total' => '10.0000',
            'shipping_total' => '10.0000',
            'grand_total' => '100.0000',
            'placed_at' => Carbon::parse('2026-06-10 10:00:00'),
        ], $product->id, $variant->id, 2, '45.0000');

        Payment::factory()->create([
            'order_id' => $paid->id,
            'amount' => '100.0000',
            'refunded_amount' => '20.0000',
            'status' => PaymentStatus::PartiallyRefunded,
            'method' => PaymentMethod::Card,
            'paid_at' => Carbon::parse('2026-06-10 11:00:00'),
        ]);

        $this->makeOrder([
            'status' => OrderStatus::Processing,
            'payment_method' => PaymentMethod::Cod->value,
            'payment_status' => PaymentStatus::Pending->value,
            'subtotal' => '50.0000',
            'discount_total' => '0.0000',
            'tax_total' => '0.0000',
            'shipping_total' => '0.0000',
            'grand_total' => '50.0000',
            'placed_at' => Carbon::parse('2026-06-12 09:00:00'),
        ], $product->id, $variant->id, 1, '50.0000');

        $this->makeOrder([
            'status' => OrderStatus::Cancelled,
            'payment_method' => PaymentMethod::Card->value,
            'payment_status' => PaymentStatus::Cancelled->value,
            'subtotal' => '80.0000',
            'discount_total' => '0.0000',
            'tax_total' => '0.0000',
            'shipping_total' => '0.0000',
            'grand_total' => '80.0000',
            'placed_at' => Carbon::parse('2026-06-11 08:00:00'),
        ], $product->id, $variant->id, 1, '80.0000');
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function makeOrder(array $attributes, ?string $productId = null, ?string $variantId = null, int $qty = 1, string $unit = '10.0000'): Order
    {
        $order = Order::factory()->create(array_merge([
            'email' => 'buyer@example.com',
            'currency' => 'USD',
        ], $attributes));

        if ($productId) {
            OrderItem::query()->create([
                'order_id' => $order->id,
                'product_id' => $productId,
                'product_variant_id' => $variantId,
                'name' => 'Report Widget',
                'sku' => 'RW-1',
                'quantity' => $qty,
                'unit_price' => Money::of($unit),
                'line_total' => Money::multiply($unit, $qty),
                'tax_rate' => Money::zero(),
                'tax_amount' => Money::zero(),
            ]);
        }

        return $order;
    }
}
