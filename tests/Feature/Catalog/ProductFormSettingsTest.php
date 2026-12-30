<?php

namespace Tests\Feature\Catalog;

use App\Core\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Store\Contracts\StoreSettingsContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductFormSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_catalog_settings_page_shows_product_seo_and_dimension_toggles(): void
    {
        $this->actingAs($this->storeOwner(), 'web')
            ->get(route('admin.store.settings.edit', 'catalog'))
            ->assertOk()
            ->assertSee('Catalog')
            ->assertSee('Product SEO fields')
            ->assertSee('Product dimensions');
    }

    public function test_product_form_shows_seo_and_dimensions_by_default(): void
    {
        $this->actingAs($this->productManager(), 'web')
            ->get(route('admin.products.create'))
            ->assertOk()
            ->assertSee('SEO title')
            ->assertSee('SEO description')
            ->assertSee('Dimensions')
            ->assertSee('name="weight"', false);
    }

    public function test_hiding_product_seo_and_dimensions_removes_those_fields_from_the_form(): void
    {
        $this->actingAs($this->storeOwner(), 'web')
            ->put(route('admin.store.settings.update', 'catalog'), [])
            ->assertRedirect(route('admin.store.settings.edit', 'catalog'))
            ->assertSessionHasNoErrors();

        $settings = app(StoreSettingsContract::class)->current();
        $this->assertFalse($settings->showsProductSeo());
        $this->assertFalse($settings->showsProductDimensions());

        $this->actingAs($this->productManager(), 'web')
            ->get(route('admin.products.create'))
            ->assertOk()
            ->assertDontSee('SEO title')
            ->assertDontSee('SEO description')
            ->assertDontSee('Dimensions')
            ->assertDontSee('name="weight"', false)
            ->assertDontSee('name="seo_title"', false);
    }

    public function test_saving_a_product_keeps_hidden_seo_and_dimension_values(): void
    {
        $product = Product::factory()->create([
            'name' => 'Hidden Fields Rice',
            'sku' => 'RICE-HIDE',
            'seo_title' => 'Rice SEO',
            'seo_description' => 'Rice description',
            'weight' => '1.2500',
            'length' => '10.0000',
            'width' => '8.0000',
            'height' => '4.0000',
        ]);

        app(StoreSettingsContract::class)->update([
            'catalog_settings' => [
                'product_seo' => false,
                'product_dimensions' => false,
            ],
        ]);

        $this->actingAs($this->productManager(), 'web')
            ->put(route('admin.products.update', $product), [
                'name' => 'Hidden Fields Rice',
                'type' => 'simple',
                'status' => 'published',
                'sku' => 'RICE-HIDE',
                'regular_price' => '10.00',
                'seo_title' => 'Should not save',
                'seo_description' => 'Should not save',
                'weight' => '9.0000',
                'length' => '1.0000',
                'width' => '1.0000',
                'height' => '1.0000',
            ])
            ->assertRedirect(route('admin.products.edit', $product));

        $product->refresh();

        $this->assertSame('Rice SEO', $product->seo_title);
        $this->assertSame('Rice description', $product->seo_description);
        $this->assertSame('1.2500', $product->weight);
        $this->assertSame('10.0000', $product->length);
        $this->assertSame('8.0000', $product->width);
        $this->assertSame('4.0000', $product->height);
    }

    public function test_product_manager_cannot_change_catalog_field_settings(): void
    {
        $this->actingAs($this->productManager(), 'web')
            ->put(route('admin.store.settings.update', 'catalog'), [
                'product_seo' => '0',
            ])
            ->assertForbidden();
    }

    private function storeOwner(): User
    {
        $user = User::factory()->create();
        $user->assignRole('store_owner');

        return $user;
    }

    private function productManager(): User
    {
        $user = User::factory()->create();
        $user->assignRole('product_manager');

        return $user;
    }
}
