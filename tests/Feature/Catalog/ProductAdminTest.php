<?php

namespace Tests\Feature\Catalog;

use App\Core\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Models\User;
use App\Modules\Catalog\Enums\ProductStatus;
use App\Modules\Catalog\Models\Product;
use App\Modules\Categories\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_authorized_admin_can_crud_products(): void
    {
        $user = User::factory()->create();
        $user->assignRole('product_manager');
        $category = Category::factory()->create();

        $this->actingAs($user, 'web')
            ->post(route('admin.products.store'), [
                'name' => 'Trail Shoe',
                'type' => 'simple',
                'status' => 'published',
                'sku' => 'SHOE-1',
                'regular_price' => '89.99',
                'sale_price' => '79.99',
                'cost_price' => '40.00',
                'category_ids' => [$category->id],
                'is_featured' => '1',
            ])
            ->assertRedirect();

        $product = Product::query()->where('sku', 'SHOE-1')->firstOrFail();
        $this->assertTrue($product->categories->contains('id', $category->id));
        $this->assertSame('79.9900', $product->defaultVariant->sale_price);

        $this->actingAs($user, 'web')
            ->get(route('admin.products.index', ['q' => 'Trail']))
            ->assertOk()
            ->assertSee('Trail Shoe');

        $this->actingAs($user, 'web')
            ->put(route('admin.products.update', $product), [
                'name' => 'Trail Shoe Pro',
                'type' => 'simple',
                'status' => 'draft',
                'sku' => 'SHOE-1',
                'regular_price' => '99.99',
                'category_ids' => [$category->id],
            ])
            ->assertRedirect(route('admin.products.edit', $product));

        $this->assertSame('Trail Shoe Pro', $product->fresh()->name);
        $this->assertSame(ProductStatus::Draft, $product->fresh()->status);
    }

    public function test_product_type_can_only_be_chosen_when_creating(): void
    {
        $user = User::factory()->create();
        $user->assignRole('product_manager');
        $product = Product::factory()->create();

        $this->actingAs($user, 'web')
            ->get(route('admin.products.create'))
            ->assertOk()
            ->assertDontSee('disabled="disabled"', false);

        $this->actingAs($user, 'web')
            ->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertSee('disabled="disabled"', false)
            ->assertSee('<input type="hidden" name="type" value="'.$product->type->value.'">', false);
    }

    public function test_bulk_publish_and_duplicate_actions(): void
    {
        $user = User::factory()->create();
        $user->assignRole('product_manager');

        $product = Product::factory()->create(['status' => ProductStatus::Draft]);

        $this->actingAs($user, 'web')
            ->post(route('admin.products.bulk'), [
                'action' => 'publish',
                'ids' => [$product->id],
            ])
            ->assertRedirect();

        $this->assertSame(ProductStatus::Published, $product->fresh()->status);

        $this->actingAs($user, 'web')
            ->post(route('admin.products.duplicate', $product))
            ->assertRedirect();

        $this->assertDatabaseHas('products', ['name' => $product->name.' (Copy)']);
    }

    public function test_unauthorized_user_cannot_manage_products(): void
    {
        $user = User::factory()->create();
        $user->assignRole('order_manager');

        $this->actingAs($user, 'web')
            ->get(route('admin.products.create'))
            ->assertForbidden();
    }

    public function test_validation_rejects_invalid_price_format(): void
    {
        $user = User::factory()->create();
        $user->assignRole('product_manager');

        $this->actingAs($user, 'web')
            ->from(route('admin.products.create'))
            ->post(route('admin.products.store'), [
                'name' => 'Bad',
                'type' => 'simple',
                'status' => 'draft',
                'regular_price' => '12.345',
            ])
            ->assertRedirect(route('admin.products.create'))
            ->assertSessionHasErrors('regular_price');
    }
}
