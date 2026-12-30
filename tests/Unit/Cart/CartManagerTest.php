<?php

namespace Tests\Unit\Cart;

use App\Core\Support\Money;
use App\Modules\Cart\Contracts\CartManagerContract;
use App\Modules\Cart\Exceptions\CartException;
use App\Modules\Cart\Models\Cart;
use App\Modules\Cart\Services\CartManager;
use App\Modules\Catalog\Models\Product;
use App\Modules\Customers\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class CartManagerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cart_uses_hashed_session_token(): void
    {
        $product = Product::factory()->published()->create();
        $variant = $product->variants()->firstOrFail();

        $request = Request::create('/cart', 'GET');
        $request->setLaravelSession($this->app['session']->driver());

        /** @var CartManagerContract $carts */
        $carts = $this->app->make(CartManagerContract::class);
        $carts->add($request, $variant->id, 1);

        $token = $request->session()->get(CartManager::SESSION_TOKEN_KEY);
        $this->assertIsString($token);
        $this->assertGreaterThanOrEqual(32, strlen($token));

        $cart = Cart::query()->firstOrFail();
        $this->assertNull($cart->customer_id);
        $this->assertSame(
            hash_hmac('sha256', $token, (string) config('app.key')),
            $cart->guest_token_hash
        );
        $this->assertDatabaseMissing('carts', ['guest_token_hash' => $token]);
    }

    public function test_merge_skips_unpurchasable_guest_lines(): void
    {
        $customer = Customer::factory()->create();
        $available = Product::factory()->published()->create(['name' => 'Keep Me']);
        $draft = Product::factory()->create(['name' => 'Drop Me']);

        $request = Request::create('/cart', 'GET');
        $request->setLaravelSession($this->app['session']->driver());

        /** @var CartManagerContract $carts */
        $carts = $this->app->make(CartManagerContract::class);
        $carts->add($request, $available->variants()->firstOrFail()->id, 1);

        $guestCart = Cart::query()->whereNull('customer_id')->firstOrFail();
        $guestCart->items()->create([
            'product_id' => $draft->id,
            'product_variant_id' => $draft->variants()->firstOrFail()->id,
            'quantity' => 1,
            'unit_price' => Money::of('1.0000'),
            'product_name' => $draft->name,
            'variant_name' => null,
            'sku' => 'DRAFT',
        ]);

        $carts->mergeGuestCartIntoCustomer($request, $customer);

        $customerCart = Cart::query()->where('customer_id', $customer->id)->firstOrFail();
        $this->assertCount(1, $customerCart->items);
        $this->assertSame('Keep Me', $customerCart->items->first()->product_name);
        $this->assertSame(0, Cart::query()->whereNull('customer_id')->count());
    }

    public function test_add_rejects_quantity_below_one(): void
    {
        $product = Product::factory()->published()->create();
        $request = Request::create('/cart', 'POST');
        $request->setLaravelSession($this->app['session']->driver());

        $this->expectException(CartException::class);

        $this->app->make(CartManagerContract::class)->add(
            $request,
            $product->variants()->firstOrFail()->id,
            0
        );
    }
}
