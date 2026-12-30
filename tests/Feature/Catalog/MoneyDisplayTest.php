<?php

namespace Tests\Feature\Catalog;

use App\Core\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Models\User;
use App\Modules\Catalog\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MoneyDisplayTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_storefront_and_admin_show_prices_with_two_decimal_places(): void
    {
        $product = Product::factory()->published()->create(['name' => 'Two Decimal Lamp']);
        $product->variants()->update(['regular_price' => '49.9900', 'sale_price' => null]);

        $this->get(route('storefront.products.show', $product->slug))
            ->assertOk()
            ->assertSee('49.99')
            ->assertDontSee('49.9900');

        $user = User::factory()->create();
        $user->assignRole('product_manager');

        $this->actingAs($user, 'web')
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('49.99')
            ->assertDontSee('49.9900');

        $this->actingAs($user, 'web')
            ->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertSee('49.99')
            ->assertDontSee('49.9900');
    }

    public function test_product_form_rejects_prices_with_more_than_two_decimal_places(): void
    {
        $user = User::factory()->create();
        $user->assignRole('product_manager');

        $this->actingAs($user, 'web')
            ->from(route('admin.products.create'))
            ->post(route('admin.products.store'), [
                'name' => 'Too Precise',
                'type' => 'simple',
                'status' => 'draft',
                'regular_price' => '12.345',
            ])
            ->assertRedirect(route('admin.products.create'))
            ->assertSessionHasErrors('regular_price');
    }
}
