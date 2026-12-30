<?php

namespace Tests\Feature\Brands;

use App\Core\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Models\User;
use App\Modules\Brands\Models\Brand;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BrandAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_authorized_admin_can_crud_brands(): void
    {
        $user = User::factory()->create();
        $user->assignRole('product_manager');

        $this->actingAs($user, 'web')
            ->post(route('admin.brands.store'), [
                'name' => 'Madhuma',
                'description' => 'House brand',
                'meta_title' => 'Madhuma',
                'is_active' => '1',
                'sort_order' => 1,
            ])
            ->assertRedirect();

        $brand = Brand::query()->where('name', 'Madhuma')->firstOrFail();
        $this->assertSame('madhuma', $brand->slug);

        $this->actingAs($user, 'web')
            ->put(route('admin.brands.update', $brand), [
                'name' => 'Madhuma Official',
                'is_active' => '1',
                'sort_order' => 5,
            ])
            ->assertRedirect(route('admin.brands.edit', $brand));

        $this->assertSame('Madhuma Official', $brand->fresh()->name);

        $this->actingAs($user, 'web')
            ->delete(route('admin.brands.destroy', $brand))
            ->assertRedirect(route('admin.brands.index'));

        $this->assertDatabaseMissing('brands', ['id' => $brand->id]);
    }

    public function test_guest_cannot_view_brands(): void
    {
        $this->get(route('admin.brands.index'))->assertRedirect(route('admin.login'));
    }
}
