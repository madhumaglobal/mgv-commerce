<?php

namespace Tests\Feature\Cart;

use App\Core\Support\Money;
use App\Modules\Cart\Models\Cart;
use App\Modules\Cart\Models\CartItem;
use App\Modules\Cart\Services\CartManager;
use App\Modules\Catalog\Enums\ProductStatus;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Customers\Models\Customer;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Inventory\Models\InventoryLocation;
use App\Modules\Promotions\Models\Coupon;
use App\Modules\Store\Contracts\StoreSettingsContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontCartTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_add_update_and_remove_cart_items(): void
    {
        $product = Product::factory()->published()->create(['name' => 'Trail Bottle']);
        $variant = $product->variants()->firstOrFail();

        $this->post(route('storefront.cart.items.store'), [
            'variant_id' => $variant->id,
            'quantity' => 2,
            'unit_price' => '0.0100',
        ])->assertRedirect(route('storefront.cart'));

        $this->assertDatabaseCount('carts', 1);
        $this->assertDatabaseCount('cart_items', 1);

        $item = CartItem::query()->firstOrFail();
        $this->assertSame('2.000', $item->quantity);
        $this->assertTrue(Money::equals((string) $item->unit_price, $variant->effectivePrice()));
        $this->assertFalse(Money::equals((string) $item->unit_price, '0.0100'));

        $this->get(route('storefront.cart'))
            ->assertOk()
            ->assertSee('Trail Bottle')
            ->assertSee(Money::format($variant->effectivePrice()));

        $this->from(route('storefront.cart'))
            ->patch(route('storefront.cart.items.update', $item->id), ['quantity' => 3])
            ->assertRedirect(route('storefront.cart'));

        $this->assertSame('3.000', $item->fresh()->quantity);

        $this->from(route('storefront.cart'))
            ->delete(route('storefront.cart.items.destroy', $item->id))
            ->assertRedirect(route('storefront.cart'));

        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_cart_rejects_unpublished_and_inactive_variants(): void
    {
        $draft = Product::factory()->create([
            'name' => 'Draft Mug',
            'status' => ProductStatus::Draft,
        ]);
        $draftVariant = $draft->variants()->firstOrFail();

        $this->from(route('storefront.products.index'))
            ->post(route('storefront.cart.items.store'), [
                'variant_id' => $draftVariant->id,
                'quantity' => 1,
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('cart');

        $published = Product::factory()->published()->create(['name' => 'Active Mug']);
        $inactive = ProductVariant::factory()->create([
            'product_id' => $published->id,
            'is_active' => false,
            'name' => 'Inactive option',
        ]);

        $this->from(route('storefront.products.index'))
            ->post(route('storefront.cart.items.store'), [
                'variant_id' => $inactive->id,
                'quantity' => 1,
            ])
            ->assertSessionHasErrors('cart');
    }

    public function test_cart_enforces_stock_limits_and_refreshes_stale_lines(): void
    {
        $product = Product::factory()->published()->create(['name' => 'Limited Lamp']);
        $variant = $product->variants()->firstOrFail();
        $variant->forceFill(['regular_price' => Money::of('20.0000'), 'sale_price' => null])->save();

        $location = InventoryLocation::factory()->default()->create();
        InventoryItem::factory()->forVariant($variant)->create([
            'inventory_location_id' => $location->id,
            'on_hand' => 2,
            'reserved' => 0,
        ]);

        $this->post(route('storefront.cart.items.store'), [
            'variant_id' => $variant->id,
            'quantity' => 2,
        ])->assertRedirect(route('storefront.cart'));

        $this->from(route('storefront.cart'))
            ->post(route('storefront.cart.items.store'), [
                'variant_id' => $variant->id,
                'quantity' => 1,
            ])
            ->assertSessionHasErrors('cart');

        $item = CartItem::query()->firstOrFail();
        $item->forceFill(['unit_price' => Money::of('9.0000'), 'quantity' => 5])->save();
        $variant->forceFill(['regular_price' => Money::of('25.0000')])->save();
        InventoryItem::query()->where('product_variant_id', $variant->id)->update(['on_hand' => 1]);

        $response = $this->get(route('storefront.cart'))->assertOk();
        $response->assertSee('Price for "Limited Lamp" was updated.');
        $response->assertSee('Quantity for "Limited Lamp" was reduced to available stock.');

        $item->refresh();
        $this->assertSame('1.000', $item->quantity);
        $this->assertTrue(Money::equals((string) $item->unit_price, '25.0000'));
    }

    public function test_cart_removes_deleted_and_unpublished_products_on_refresh(): void
    {
        $product = Product::factory()->published()->create(['name' => 'Gone Gadget']);
        $variant = $product->variants()->firstOrFail();

        $this->post(route('storefront.cart.items.store'), [
            'variant_id' => $variant->id,
            'quantity' => 1,
        ])->assertRedirect(route('storefront.cart'));

        $product->delete();

        $this->get(route('storefront.cart'))
            ->assertOk()
            ->assertSee('was removed because it is no longer available')
            ->assertSee('Your cart is empty');

        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_coupon_discount_tax_shipping_and_grand_total_are_server_calculated(): void
    {
        config([
            'mgv.shipping.flat_rate' => '5.0000',
            'mgv.shipping.free_from' => '9999.0000',
        ]);

        app(StoreSettingsContract::class)->update([
            'tax_settings' => [
                'tax_enabled' => true,
                'prices_include_tax' => false,
                'default_tax_rate' => 10,
                'tax_label' => 'Sales tax',
            ],
        ]);

        $product = Product::factory()->published()->create(['name' => 'Taxable Tee']);
        $variant = $product->variants()->firstOrFail();
        $variant->forceFill(['regular_price' => Money::of('40.0000'), 'sale_price' => null])->save();

        Coupon::factory()->fixed('5.0000')->create([
            'code' => 'SAVE5',
            'name' => 'Save five',
            'is_active' => true,
        ]);

        $this->post(route('storefront.cart.items.store'), [
            'variant_id' => $variant->id,
            'quantity' => 1,
        ])->assertRedirect(route('storefront.cart'));

        $this->from(route('storefront.cart'))
            ->post(route('storefront.cart.coupon.apply'), ['code' => 'SAVE5'])
            ->assertRedirect(route('storefront.cart'));

        // subtotal 40, discount 5, taxable 35, tax 3.5, shipping 5 => 43.5
        $this->get(route('storefront.cart'))
            ->assertOk()
            ->assertSee('SAVE5')
            ->assertSee('40.00')
            ->assertSee('5.00')
            ->assertSee('3.50')
            ->assertSee('43.50');
    }

    public function test_guest_cart_merges_into_customer_cart_on_login(): void
    {
        $customer = Customer::factory()->create([
            'email' => 'shopper@example.com',
            'password' => 'Password12345',
            'email_verified_at' => now(),
        ]);

        $guestProduct = Product::factory()->published()->create(['name' => 'Guest Hat']);
        $customerProduct = Product::factory()->published()->create(['name' => 'Account Scarf']);
        $guestVariant = $guestProduct->variants()->firstOrFail();
        $customerVariant = $customerProduct->variants()->firstOrFail();

        $this->post(route('storefront.cart.items.store'), [
            'variant_id' => $guestVariant->id,
            'quantity' => 2,
        ])->assertRedirect(route('storefront.cart'));

        $this->assertTrue(session()->has(CartManager::SESSION_TOKEN_KEY));
        $this->assertSame(1, Cart::query()->whereNull('customer_id')->count());

        $existing = Cart::query()->create([
            'customer_id' => $customer->id,
            'currency' => 'USD',
        ]);
        $existing->items()->create([
            'product_id' => $customerProduct->id,
            'product_variant_id' => $customerVariant->id,
            'quantity' => 1,
            'unit_price' => $customerVariant->effectivePrice(),
            'product_name' => $customerProduct->name,
            'variant_name' => $customerVariant->name,
            'sku' => $customerVariant->sku,
        ]);

        $this->post('/account/login', [
            'email' => 'shopper@example.com',
            'password' => 'Password12345',
        ])->assertRedirect(route('customer.dashboard'));

        $this->assertAuthenticated('customer');
        $this->assertFalse(session()->has(CartManager::SESSION_TOKEN_KEY));
        $this->assertSame(0, Cart::query()->whereNull('customer_id')->count());

        $customerCart = Cart::query()->where('customer_id', $customer->id)->firstOrFail();
        $this->assertCount(2, $customerCart->items);
        $this->assertTrue($customerCart->items->contains(fn (CartItem $item) => $item->product_variant_id === $guestVariant->id && $item->quantity === '2.000'));
        $this->assertTrue($customerCart->items->contains(fn (CartItem $item) => $item->product_variant_id === $customerVariant->id && $item->quantity === '1.000'));
    }

    public function test_authenticated_customer_cart_is_persisted_separately_from_guest(): void
    {
        $customer = Customer::factory()->create(['email_verified_at' => now()]);
        $product = Product::factory()->published()->create(['name' => 'Member Mug']);
        $variant = $product->variants()->firstOrFail();

        $this->actingAs($customer, 'customer')
            ->post(route('storefront.cart.items.store'), [
                'variant_id' => $variant->id,
                'quantity' => 1,
            ])
            ->assertRedirect(route('storefront.cart'));

        $this->assertDatabaseHas('carts', [
            'customer_id' => $customer->id,
            'guest_token_hash' => null,
        ]);
    }

    public function test_invalid_quantities_are_rejected(): void
    {
        $product = Product::factory()->published()->create();
        $variant = $product->variants()->firstOrFail();

        $this->from(route('storefront.products.show', $product->slug))
            ->post(route('storefront.cart.items.store'), [
                'variant_id' => $variant->id,
                'quantity' => 0,
            ])
            ->assertSessionHasErrors('quantity');

        $this->post(route('storefront.cart.items.store'), [
            'variant_id' => $variant->id,
            'quantity' => 1,
        ])->assertRedirect(route('storefront.cart'));

        $item = CartItem::query()->firstOrFail();

        $this->from(route('storefront.cart'))
            ->patch(route('storefront.cart.items.update', $item->id), ['quantity' => 1000])
            ->assertSessionHasErrors('quantity');
    }
}
