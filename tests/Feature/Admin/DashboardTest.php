<?php

namespace Tests\Feature\Admin;

use App\Core\Admin\Services\DashboardMetrics;
use App\Core\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Models\User;
use App\Modules\Customers\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_dashboard_uses_real_customer_count_and_zero_order_metrics_when_empty(): void
    {
        Customer::factory()->count(3)->create();

        $metrics = $this->app->make(DashboardMetrics::class)->all();

        $this->assertSame(3, $metrics['total_customers']);
        $this->assertSame(0, $metrics['total_orders']);
        $this->assertSame(0.0, $metrics['total_sales']);
        $this->assertSame(0.0, $metrics['average_order_value']);
        $this->assertTrue($metrics['availability']['orders']);
        $this->assertTrue($metrics['availability']['customers']);
        $this->assertTrue($metrics['best_selling_products']->isEmpty());
        $this->assertTrue($metrics['recent_orders']->isEmpty());
        $this->assertCount(14, $metrics['sales_chart']['labels']);
        $this->assertSame(array_fill(0, 14, 0.0), $metrics['sales_chart']['values']);
    }

    public function test_authorized_admin_can_view_dashboard_shell(): void
    {
        $user = User::factory()->create();
        $user->assignRole('store_owner');

        $this->actingAs($user, 'web')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('Total sales')
            ->assertSee('Total customers')
            ->assertSee('Showing real values only')
            ->assertSee('No recent orders')
            ->assertSee('data-vendor-logo', false)
            ->assertSee('Build with')
            ->assertSee('MGV Commerce')
            ->assertSee('Version '.trim((string) file_get_contents(base_path('VERSION'))))
            ->assertSee(rtrim((string) config('mgone.vendor_url'), '/').'/products/mgv-commerce', false)
            ->assertDontSee('/open-source/mgv-commerce');
    }

    public function test_user_without_admin_access_cannot_view_dashboard(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'web')
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_users_index_supports_search_filter_and_respects_permission(): void
    {
        $actor = User::factory()->create(['name' => 'Alpha Admin', 'email' => 'alpha@example.com']);
        $actor->assignRole('store_owner');

        User::factory()->create(['name' => 'Beta Staff', 'email' => 'beta@example.com']);

        $denied = User::factory()->create();
        $denied->assignRole('product_manager');

        $this->actingAs($denied, 'web')
            ->get(route('admin.users.index'))
            ->assertForbidden();

        $response = $this->actingAs($actor, 'web')
            ->get(route('admin.users.index', ['q' => 'Beta']))
            ->assertOk()
            ->assertSee('Beta Staff')
            ->assertSee('beta@example.com');

        $this->assertStringNotContainsString(
            '<td class="font-medium">Alpha Admin</td>',
            $response->getContent()
        );
    }
}
