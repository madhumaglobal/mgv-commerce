<?php

namespace Tests\Feature\Storefront;

use App\Core\Themes\Contracts\ThemeManagerContract;
use App\Modules\Catalog\Enums\ProductType;
use App\Modules\Catalog\Enums\SoldBy;
use App\Modules\Catalog\Models\Product;
use App\Modules\Customers\Models\Customer;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Inventory\Models\InventoryLocation;
use App\Modules\Store\Contracts\StoreSettingsContract;
use App\Modules\Store\Enums\StoreType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StorefrontLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_browsing_does_not_create_a_cart(): void
    {
        $customer = Customer::factory()->create();

        $this->get(route('storefront.products.index'))->assertOk()->assertDontSee('data-cart-count', false);
        $this->actingAs($customer, 'customer')->get(route('storefront.home'))->assertOk();

        $this->assertDatabaseCount('carts', 0);
    }

    public function test_quick_add_stays_on_the_page_and_updates_the_cart_count(): void
    {
        $product = Product::factory()->published()->create(['name' => 'Desk Lamp']);
        $variant = $product->variants()->firstOrFail();

        $this->get(route('storefront.products.index'))
            ->assertOk()
            ->assertSee('Add Desk Lamp to cart');

        $this->from(route('storefront.products.index'))
            ->post(route('storefront.cart.items.store'), ['variant_id' => $variant->id, 'quantity' => 2, 'stay' => 1])
            ->assertRedirect(route('storefront.products.index'))
            ->assertSessionHas('show_cart_link', true);

        $this->get(route('storefront.products.index'))->assertOk()->assertSee('data-cart-count>2<', false);
    }

    public function test_weighed_items_count_once_in_the_cart_icon(): void
    {
        $product = Product::factory()->published()->create(['sold_by' => SoldBy::Weight, 'weight_unit' => 'kg']);

        $this->post(route('storefront.cart.items.store'), ['variant_id' => $product->variants()->firstOrFail()->id, 'quantity' => '2.5']);

        $this->get(route('storefront.home'))->assertOk()->assertSee('data-cart-count>1<', false);
    }

    public function test_cards_show_sale_and_stock_badges(): void
    {
        $sale = Product::factory()->published()->create(['name' => 'Sale Chair']);
        $sale->variants()->update(['regular_price' => '100.0000', 'sale_price' => '75.0000']);

        $soldOut = Product::factory()->published()->create(['name' => 'Gone Table']);
        InventoryItem::factory()->forVariant($soldOut->variants()->firstOrFail())->create([
            'inventory_location_id' => InventoryLocation::factory()->default()->create()->id,
            'on_hand' => 0,
            'reserved' => 0,
        ]);

        Product::factory()->variable()->published()->create(['name' => 'Sized Shirt']);

        $this->get(route('storefront.products.index'))
            ->assertOk()
            ->assertSee('-25%')
            ->assertSee('Out of stock')
            ->assertDontSee('Add Gone Table to cart')
            ->assertSee('Choose options');
    }

    public function test_listing_query_count_does_not_grow_with_more_products(): void
    {
        Product::factory()->published()->create();
        $this->get(route('storefront.products.index'));

        $count = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get(route('storefront.products.index'))->assertOk();
            $queries = count(DB::getQueryLog());
            DB::disableQueryLog();

            return $queries;
        };

        $single = $count();
        Product::factory()->published()->count(6)->create();

        $this->assertSame($single, $count());
    }

    public function test_product_page_shows_specifications_and_hides_disabled_dimensions(): void
    {
        $product = Product::factory()->published()->create(['weight' => '2.5', 'description' => 'Solid oak.']);
        app(StoreSettingsContract::class)->update(['appearance_settings' => ['footer_pages' => []]]);

        $this->get(route('storefront.products.show', $product->slug))
            ->assertOk()
            ->assertSee('Specifications')
            ->assertSee('data-sticky-cart', false)
            ->assertSee(route('storefront.pages.show', 'returns'), false);

        app(StoreSettingsContract::class)->update(['catalog_settings' => ['product_seo' => true, 'product_dimensions' => false]]);

        $this->get(route('storefront.products.show', $product->slug))
            ->assertOk()
            ->assertDontSee('Specifications');
    }

    public function test_active_filters_can_be_removed(): void
    {
        Product::factory()->published()->create();

        $this->get(route('storefront.products.index', ['price_min' => '1', 'sort' => 'name_asc']))
            ->assertOk()
            ->assertSee('Remove filter')
            ->assertSee('href="'.route('storefront.products.index', ['sort' => 'name_asc']).'"', false);
    }

    public function test_offline_store_offers_a_call_to_the_store(): void
    {
        app(StoreSettingsContract::class)->update(['store_type' => StoreType::Offline->value, 'contact_phone' => '+91 98765-43210']);
        $product = Product::factory()->published()->create(['type' => ProductType::Simple]);

        $this->get(route('storefront.products.index'))
            ->assertOk()
            ->assertSee('Call store')
            ->assertSee('href="tel:+919876543210"', false)
            ->assertDontSee('Add '.$product->name.' to cart');
        $this->get(route('storefront.products.show', $product->slug))->assertOk()->assertDontSee('data-sticky-cart', false);
    }

    public function test_child_theme_renders_inherited_pages(): void
    {
        app(ThemeManagerContract::class)->activate('starter');
        $product = Product::factory()->published()->create();

        foreach ([route('storefront.home'), route('storefront.products.index'), route('storefront.products.show', $product->slug), route('storefront.cart'), route('customer.login')] as $url) {
            $this->get($url)->assertOk();
        }

        $this->get(route('customer.login'))
            ->assertSee('<button type="submit" class="sf-btn w-full">', false)
            ->assertDontSee('::button');
    }
}
