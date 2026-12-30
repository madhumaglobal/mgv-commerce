<?php

namespace Tests\Feature\Categories;

use App\Core\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Models\User;
use App\Modules\Catalog\Models\Attribute;
use App\Modules\Categories\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_authorized_admin_can_crud_categories(): void
    {
        $user = User::factory()->create();
        $user->assignRole('product_manager');

        $this->actingAs($user, 'web')
            ->post(route('admin.categories.store'), [
                'name' => 'Electronics',
                'description' => 'Devices and gadgets',
                'meta_title' => 'Electronics',
                'is_active' => '1',
                'sort_order' => 1,
            ])
            ->assertRedirect();

        $category = Category::query()->where('slug', 'electronics')->firstOrFail();

        $this->actingAs($user, 'web')
            ->get(route('admin.categories.index'))
            ->assertOk()
            ->assertSee('Electronics');

        $this->actingAs($user, 'web')
            ->put(route('admin.categories.update', $category), [
                'name' => 'Consumer Electronics',
                'slug' => 'consumer-electronics',
                'is_active' => '1',
                'sort_order' => 2,
                'meta_description' => 'Shop electronics',
            ])
            ->assertRedirect(route('admin.categories.edit', $category));

        $this->assertSame('Consumer Electronics', $category->fresh()->name);
        $this->assertSame('consumer-electronics', $category->fresh()->slug);
    }

    public function test_category_can_assign_attributes(): void
    {
        $user = User::factory()->create();
        $user->assignRole('product_manager');

        $category = Category::factory()->create(['name' => 'Bags']);
        $attribute = Attribute::factory()->create(['name' => 'Material']);

        $this->actingAs($user, 'web')
            ->put(route('admin.categories.update', $category), [
                'name' => 'Bags',
                'is_active' => '1',
                'sort_order' => 0,
                'attribute_ids' => [$attribute->id],
                'attribute_config' => [
                    $attribute->id => [
                        'is_required' => '1',
                        'is_filterable' => '1',
                        'sort_order' => 3,
                    ],
                ],
            ])
            ->assertRedirect();

        $this->assertTrue($category->fresh()->attributes->contains('id', $attribute->id));
        $this->assertTrue((bool) $category->fresh()->attributes->first()->pivot->is_required);
    }

    public function test_unauthorized_user_cannot_manage_categories(): void
    {
        $user = User::factory()->create();
        $user->assignRole('order_manager');

        $this->actingAs($user, 'web')
            ->get(route('admin.categories.index'))
            ->assertForbidden();
    }

    public function test_rejects_circular_parent_via_admin_form(): void
    {
        $user = User::factory()->create();
        $user->assignRole('product_manager');

        $root = Category::factory()->create(['name' => 'Root']);
        $child = Category::factory()->childOf($root)->create(['name' => 'Child']);

        $this->actingAs($user, 'web')
            ->from(route('admin.categories.edit', $root))
            ->put(route('admin.categories.update', $root), [
                'name' => 'Root',
                'parent_id' => $child->id,
                'is_active' => '1',
                'sort_order' => 0,
            ])
            ->assertRedirect(route('admin.categories.edit', $root))
            ->assertSessionHasErrors('parent_id');
    }
}
