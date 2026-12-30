<?php

namespace App\Modules\Cart\Http\Controllers\Storefront;

use App\Core\Themes\Concerns\RendersTheme;
use App\Http\Controllers\Controller;
use App\Modules\Cart\Contracts\CartManagerContract;
use App\Modules\Cart\Exceptions\CartException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    use RendersTheme;

    public function __construct(
        private readonly CartManagerContract $carts,
    ) {}

    public function show(Request $request): View
    {
        $summary = $this->carts->summary($request);

        return $this->themeView('pages.cart', [
            'summary' => $summary,
            'lines' => collect($summary->lines),
            'seo' => [
                'title' => 'Cart',
                'description' => 'Review items in your cart.',
                'canonical' => route('storefront.cart'),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'variant_id' => ['required', 'string'],
            'quantity' => ['nullable', 'numeric', 'min:0.001', 'max:999'],
            'stay' => ['nullable', 'boolean'],
        ]);

        try {
            $summary = $this->carts->add(
                $request,
                $validated['variant_id'],
                (string) ($validated['quantity'] ?? '1')
            );
        } catch (CartException $exception) {
            return back()->withErrors(['cart' => $exception->getMessage()]);
        }

        if ($request->boolean('stay')) {
            return back()
                ->with('status', 'Added to cart.')
                ->with('show_cart_link', true)
                ->with('cart_messages', $summary->messages);
        }

        return redirect()
            ->route('storefront.cart')
            ->with('status', 'Added to cart.')
            ->with('cart_messages', $summary->messages);
    }

    public function update(Request $request, string $item): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'numeric', 'min:0', 'max:999'],
        ]);

        try {
            $summary = $this->carts->update($request, $item, (string) $validated['quantity']);
        } catch (CartException $exception) {
            return back()->withErrors(['cart' => $exception->getMessage()]);
        }

        return back()
            ->with('status', 'Cart updated.')
            ->with('cart_messages', $summary->messages);
    }

    public function destroy(Request $request, string $item): RedirectResponse
    {
        try {
            $this->carts->remove($request, $item);
        } catch (CartException $exception) {
            return back()->withErrors(['cart' => $exception->getMessage()]);
        }

        return back()->with('status', 'Item removed.');
    }

    public function applyCoupon(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:64'],
        ]);

        try {
            $this->carts->applyCoupon($request, $validated['code']);
        } catch (CartException $exception) {
            return back()->withErrors(['coupon' => $exception->getMessage()]);
        }

        return back()->with('status', 'Coupon applied.');
    }

    public function removeCoupon(Request $request): RedirectResponse
    {
        $this->carts->removeCoupon($request);

        return back()->with('status', 'Coupon removed.');
    }
}
