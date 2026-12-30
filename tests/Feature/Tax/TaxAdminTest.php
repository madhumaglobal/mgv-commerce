<?php

namespace Tests\Feature\Tax;

use App\Core\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Models\User;
use App\Modules\Tax\Models\TaxClass;
use App\Modules\Tax\Models\TaxRate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaxAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_admin_can_manage_tax_classes_and_rates(): void
    {
        $user = User::factory()->create();
        $user->assignRole('store_manager');

        $this->actingAs($user, 'web')
            ->post(route('admin.tax.classes.store'), [
                'code' => 'reduced',
                'name' => 'Reduced',
                'is_active' => '1',
            ])
            ->assertRedirect();

        $class = TaxClass::query()->where('code', 'reduced')->firstOrFail();

        $this->actingAs($user, 'web')
            ->post(route('admin.tax.rates.store'), [
                'tax_class_id' => $class->id,
                'name' => 'EU reduced',
                'country_code' => 'DE',
                'state_code' => '',
                'rate' => '7',
                'priority' => 1,
                'is_active' => '1',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('tax_rates', [
            'tax_class_id' => $class->id,
            'country_code' => 'DE',
            'name' => 'EU reduced',
        ]);

        $rate = TaxRate::query()->where('name', 'EU reduced')->firstOrFail();

        $this->actingAs($user, 'web')
            ->get(route('admin.tax.rates.index'))
            ->assertOk()
            ->assertSee('EU reduced');

        $this->actingAs($user, 'web')
            ->delete(route('admin.tax.rates.destroy', $rate))
            ->assertRedirect(route('admin.tax.rates.index'));
    }
}
