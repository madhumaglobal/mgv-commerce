<?php

namespace Tests\Feature\Catalog;

use App\Core\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Models\User;
use App\Modules\Catalog\Enums\AttributeType;
use App\Modules\Catalog\Models\Attribute;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttributeAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_authorized_admin_can_manage_attributes_and_values(): void
    {
        $user = User::factory()->create();
        $user->assignRole('product_manager');

        $this->actingAs($user, 'web')
            ->post(route('admin.attributes.store'), [
                'name' => 'Color',
                'type' => AttributeType::Color->value,
                'code' => 'color',
                'is_active' => '1',
                'is_filterable' => '1',
                'sort_order' => 0,
            ])
            ->assertRedirect();

        $attribute = Attribute::query()->where('code', 'color')->firstOrFail();

        $this->actingAs($user, 'web')
            ->post(route('admin.attributes.values.store', $attribute), [
                'label' => 'Crimson',
                'value' => '#DC143C',
                'is_active' => '1',
                'sort_order' => 1,
            ])
            ->assertRedirect(route('admin.attributes.edit', $attribute));

        $this->assertDatabaseHas('attribute_values', [
            'attribute_id' => $attribute->id,
            'label' => 'Crimson',
            'value' => '#DC143C',
        ]);

        $this->actingAs($user, 'web')
            ->get(route('admin.attributes.index'))
            ->assertOk()
            ->assertSee('Color');
    }

    public function test_validation_rejects_invalid_attribute_type(): void
    {
        $user = User::factory()->create();
        $user->assignRole('product_manager');

        $this->actingAs($user, 'web')
            ->from(route('admin.attributes.create'))
            ->post(route('admin.attributes.store'), [
                'name' => 'Bad',
                'type' => 'json',
            ])
            ->assertRedirect(route('admin.attributes.create'))
            ->assertSessionHasErrors('type');
    }
}
