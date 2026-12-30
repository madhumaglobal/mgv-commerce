<?php

namespace Tests\Feature\Store;

use App\Core\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Store\Contracts\StoreSettingsContract;
use App\Modules\Store\Enums\StoreType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreTypeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_choosing_offline_store_applies_the_recommended_menu(): void
    {
        $owner = $this->owner();

        $this->actingAs($owner, 'web')
            ->put(route('admin.store.settings.update', 'type'), [
                'store_type' => 'offline',
                'online_pricing' => '1',
                'use_default_menu' => '1',
            ])
            ->assertRedirect(route('admin.store.settings.edit', 'type'))
            ->assertSessionHasNoErrors();

        $this->assertSame(StoreType::Offline, app(StoreSettingsContract::class)->current()->type());

        $this->actingAs($owner, 'web')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee(route('admin.products.index'), false)
            ->assertSee(route('admin.inventory.items.index'), false)
            ->assertDontSee(route('admin.shipping.shipments.index'), false)
            ->assertDontSee(route('admin.content.banners.index'), false);
    }

    public function test_changing_store_type_can_keep_the_current_menu(): void
    {
        $this->actingAs($this->owner(), 'web')
            ->put(route('admin.store.settings.update', 'type'), ['store_type' => 'offline'])
            ->assertSessionHasNoErrors();

        $this->assertSame([], app(StoreSettingsContract::class)->current()->adminMenu['hidden']);
    }

    public function test_unknown_store_type_is_rejected(): void
    {
        $this->actingAs($this->owner(), 'web')
            ->put(route('admin.store.settings.update', 'type'), ['store_type' => 'popup'])
            ->assertSessionHasErrors('store_type');
    }

    public function test_menu_can_be_reordered_and_hidden_but_settings_stay_visible(): void
    {
        $owner = $this->owner();

        $this->actingAs($owner, 'web')
            ->put(route('admin.store.settings.update', 'menu'), [
                'visible' => ['inventory', 'products'],
                'order' => ['inventory', 'products'],
            ])
            ->assertRedirect(route('admin.store.settings.edit', 'menu'))
            ->assertSessionHasNoErrors();

        $this->actingAs($owner, 'web')
            ->get(route('admin.dashboard'))
            ->assertSeeInOrder([
                route('admin.inventory.items.index'),
                route('admin.products.index'),
                route('admin.store.settings.edit', 'general'),
            ], false)
            ->assertDontSee(route('admin.brands.index'), false);

        $this->actingAs($owner, 'web')
            ->put(route('admin.store.settings.update', 'menu'), ['reset' => '1'])
            ->assertSessionHasNoErrors();

        $this->assertNull(app(StoreSettingsContract::class)->current()->adminMenu);
    }

    public function test_menu_choices_do_not_show_items_a_role_cannot_open(): void
    {
        $user = User::factory()->create();
        $user->assignRole('product_manager');

        $this->actingAs($user, 'web')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee(route('admin.products.index'), false)
            ->assertDontSee(route('admin.store.settings.edit', 'general'), false);
    }

    public function test_offline_store_shows_catalog_without_cart_or_checkout(): void
    {
        $this->useStore(StoreType::Offline);
        $product = Product::factory()->published()->create();
        $variant = $product->variants()->firstOrFail();

        $this->get(route('storefront.products.show', $product->slug))
            ->assertOk()
            ->assertSee('Available to buy at our store.')
            ->assertDontSee(route('storefront.cart'), false);

        $this->post(route('storefront.cart.items.store'), ['variant_id' => $variant->id, 'quantity' => 1])
            ->assertRedirect(route('storefront.products.index'));
        $this->get(route('storefront.checkout'))->assertRedirect(route('storefront.products.index'));
        $this->postJson('/api/v1/cart/items', ['variant_id' => $variant->id, 'quantity' => 1])->assertForbidden();

        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_online_price_is_used_on_the_website_and_in_the_cart(): void
    {
        $product = $this->productWithOnlinePrice('15.0000');

        $this->get(route('storefront.products.show', $product->slug))->assertOk()->assertSee('15.00');
        $this->get(route('storefront.products.index', ['price_max' => '16']))->assertSee($product->name);

        $this->post(route('storefront.cart.items.store'), [
            'variant_id' => $product->defaultVariant->id,
            'quantity' => 1,
        ]);

        $this->assertDatabaseHas('cart_items', ['unit_price' => '15.0000']);
    }

    public function test_website_uses_the_shop_price_when_online_pricing_is_off(): void
    {
        $this->useStore(StoreType::Both, onlinePricing: false);
        $product = $this->productWithOnlinePrice('15.0000');

        $this->assertSame('19.9900', $product->defaultVariant->effectivePrice());
        $this->get(route('storefront.products.index', ['price_max' => '16']))->assertDontSee($product->name);
    }

    public function test_saving_a_product_without_the_online_price_field_keeps_the_stored_value(): void
    {
        $owner = $this->owner();
        $product = $this->productWithOnlinePrice('15.0000');
        $payload = [
            'name' => $product->name,
            'type' => 'simple',
            'status' => 'published',
            'sku' => $product->sku,
            'regular_price' => '19.99',
        ];

        $this->actingAs($owner, 'web')->put(route('admin.products.update', $product), $payload)->assertSessionHasNoErrors();
        $this->assertSame('15.0000', $product->defaultVariant()->first()->online_price);

        $this->actingAs($owner, 'web')
            ->put(route('admin.products.update', $product), [...$payload, 'online_price' => ''])
            ->assertSessionHasNoErrors();
        $this->assertNull($product->defaultVariant()->first()->online_price);
    }

    private function owner(): User
    {
        $user = User::factory()->create();
        $user->assignRole('store_owner');

        return $user;
    }

    private function useStore(StoreType $type, bool $onlinePricing = true): void
    {
        app(StoreSettingsContract::class)->update([
            'store_type' => $type->value,
            'online_pricing' => $onlinePricing,
        ]);
    }

    private function productWithOnlinePrice(string $price): Product
    {
        $product = Product::factory()->published()->create();
        $product->variants()->firstOrFail()->update(['online_price' => $price]);

        return $product->fresh();
    }
}
