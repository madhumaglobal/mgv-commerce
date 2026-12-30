<?php

namespace Tests\Feature\Promotions;

use App\Core\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Categories\Models\Category;
use App\Modules\Customers\Models\Customer;
use App\Modules\Promotions\Enums\CouponType;
use App\Modules\Promotions\Models\Coupon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CouponAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_authorized_admin_can_crud_coupons_with_restrictions(): void
    {
        $user = User::factory()->create();
        $user->assignRole('store_manager');

        $product = Product::factory()->published()->create(['name' => 'Promo Mug']);
        $category = Category::factory()->create(['name' => 'Drinkware']);
        $customer = Customer::factory()->create(['email' => 'vip@example.com']);

        $this->actingAs($user, 'web')
            ->post(route('admin.promotions.coupons.store'), [
                'code' => 'vip10',
                'name' => 'VIP ten percent',
                'description' => 'Members only',
                'type' => CouponType::Percentage->value,
                'value' => '10',
                'min_subtotal' => '20',
                'max_discount' => '15',
                'usage_limit' => 100,
                'usage_per_customer' => 2,
                'is_active' => '1',
                'allows_stacking' => '0',
                'product_ids' => [$product->id],
                'category_ids' => [$category->id],
                'customer_ids' => [$customer->id],
            ])
            ->assertRedirect();

        $coupon = Coupon::query()->where('code', 'VIP10')->firstOrFail();
        $this->assertSame('VIP ten percent', $coupon->name);
        $this->assertTrue($coupon->products->contains('id', $product->id));
        $this->assertTrue($coupon->categories->contains('id', $category->id));
        $this->assertTrue($coupon->customers->contains('id', $customer->id));

        $this->actingAs($user, 'web')
            ->get(route('admin.promotions.coupons.edit', $coupon))
            ->assertOk()
            ->assertSee('VIP10')
            ->assertSee('Usage history');

        $this->actingAs($user, 'web')
            ->put(route('admin.promotions.coupons.update', $coupon), [
                'code' => 'VIP10',
                'name' => 'VIP updated',
                'description' => 'Updated copy',
                'type' => CouponType::Fixed->value,
                'value' => '5',
                'is_active' => '1',
                'product_ids' => [],
                'category_ids' => [],
                'customer_ids' => [],
            ])
            ->assertRedirect(route('admin.promotions.coupons.edit', $coupon));

        $this->assertSame('VIP updated', $coupon->fresh()->name);
        $this->assertSame(CouponType::Fixed, $coupon->fresh()->type);

        $this->actingAs($user, 'web')
            ->delete(route('admin.promotions.coupons.destroy', $coupon))
            ->assertRedirect(route('admin.promotions.coupons.index'));

        $this->assertDatabaseMissing('coupons', ['id' => $coupon->id]);
    }

    public function test_guest_cannot_view_coupons(): void
    {
        $this->get(route('admin.promotions.coupons.index'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_product_manager_cannot_manage_coupons(): void
    {
        $user = User::factory()->create();
        $user->assignRole('product_manager');

        $this->actingAs($user, 'web')
            ->get(route('admin.promotions.coupons.index'))
            ->assertForbidden();
    }
}
