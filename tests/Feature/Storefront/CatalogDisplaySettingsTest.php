<?php

namespace Tests\Feature\Storefront;

use App\Core\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Models\User;
use App\Modules\Brands\Models\Brand;
use App\Modules\Catalog\Models\Product;
use App\Modules\Categories\Models\Category;
use App\Modules\Store\Contracts\StoreSettingsContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogDisplaySettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_prices_and_filters_are_shown_by_default(): void
    {
        app(StoreSettingsContract::class)->update(['catalog_settings' => ['product_seo' => false, 'product_dimensions' => false]]);
        $this->makeProduct();

        $this->get(route('storefront.products.index'))
            ->assertOk()
            ->assertSee('$75.25')
            ->assertSee('data-filters-panel', false)
            ->assertSee('value="price_asc"', false);
    }

    public function test_admin_can_turn_prices_and_filters_off_and_on(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('store_owner');
        $settings = app(StoreSettingsContract::class);

        $this->actingAs($owner, 'web')
            ->get(route('admin.store.settings.edit', 'catalog'))
            ->assertOk()
            ->assertSee('Show product prices')
            ->assertSee('Show product filters');

        $this->put(route('admin.store.settings.update', 'catalog'), [])->assertSessionHasNoErrors();
        $this->assertFalse($settings->current()->showsProductPrices());
        $this->assertFalse($settings->current()->showsProductFilters());

        $this->put(route('admin.store.settings.update', 'catalog'), ['show_prices' => '1', 'show_filters' => '1'])->assertSessionHasNoErrors();
        $this->assertTrue($settings->current()->showsProductPrices());
        $this->assertTrue($settings->current()->showsProductFilters());
    }

    public function test_hidden_prices_are_removed_from_product_pages(): void
    {
        $product = $this->makeProduct();
        $variable = Product::factory()->variable()->published()->create(['name' => 'Variable Lamp']);
        $variable->variants()->update(['regular_price' => '88.40', 'sale_price' => '80.30']);
        $brand = Brand::factory()->create();
        $product->update(['brand_id' => $brand->id]);
        app(StoreSettingsContract::class)->update(['catalog_settings' => ['show_prices' => false]]);

        $this->get(route('storefront.products.index', ['price_min' => '5000', 'sort' => 'price_desc']))
            ->assertOk()
            ->assertSee('Brass Lamp')
            ->assertSee('data-filters-panel', false)
            ->assertDontSee('75.25')
            ->assertDontSee('100.50')
            ->assertDontSee('-25%')
            ->assertDontSee('name="price_min"', false)
            ->assertDontSee('value="price_desc"', false)
            ->assertDontSee('From $5000');

        $this->get(route('storefront.home'))->assertOk()->assertDontSee('75.25');

        $this->get(route('storefront.products.show', $product->slug))
            ->assertOk()
            ->assertSee('Add to cart')
            ->assertDontSee('75.25')
            ->assertDontSee('100.50');

        $this->get(route('storefront.products.show', $variable->slug))
            ->assertOk()
            ->assertSee('data-variant-option', false)
            ->assertDontSee('80.30')
            ->assertDontSee('88.40');
    }

    public function test_hidden_filters_are_removed_and_ignored_on_every_listing(): void
    {
        $category = Category::factory()->create();
        $brand = Brand::factory()->create();
        $other = Brand::factory()->create();
        $product = $this->makeProduct();
        $product->update(['brand_id' => $brand->id]);
        $product->categories()->attach($category->id);
        app(StoreSettingsContract::class)->update(['catalog_settings' => ['show_filters' => false]]);

        $query = ['brand' => $other->id, 'category' => $category->id, 'price_min' => '5000', 'attrs' => ['size' => ['xl']]];

        foreach ([
            route('storefront.products.index', $query),
            route('storefront.search', ['q' => 'Lamp', ...$query]),
            route('storefront.categories.show', [$category->slug, ...$query]),
            route('storefront.brands.show', [$brand->slug, ...$query]),
        ] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('Brass Lamp')
                ->assertSee('$75.25')
                ->assertSee('value="price_asc"', false)
                ->assertDontSee('data-filters-panel', false)
                ->assertDontSee('data-filters-open', false)
                ->assertDontSee('Remove filter');
        }

        $this->get(route('storefront.search', ['q' => 'Lamp']))
            ->assertSee('<input type="hidden" name="q" value="Lamp">', false);
    }

    public function test_an_empty_filter_panel_is_not_shown(): void
    {
        $this->makeProduct();
        app(StoreSettingsContract::class)->update(['catalog_settings' => ['show_prices' => false]]);

        $this->get(route('storefront.products.index'))
            ->assertOk()
            ->assertDontSee('data-filters-panel', false);
    }

    private function makeProduct(): Product
    {
        $product = Product::factory()->published()->create(['name' => 'Brass Lamp']);
        $product->variants()->update(['regular_price' => '100.50', 'sale_price' => '75.25']);

        return $product;
    }
}
