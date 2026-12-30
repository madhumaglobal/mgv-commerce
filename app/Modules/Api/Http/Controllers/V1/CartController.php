<?php

namespace App\Modules\Api\Http\Controllers\V1;

use App\Http\Controllers\Controller;
use App\Modules\Api\Http\Requests\StoreCartItemRequest;
use App\Modules\Api\Support\ApiResponse;
use App\Modules\Cart\Contracts\CartManagerContract;
use App\Modules\Cart\Exceptions\CartException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CartController extends Controller
{
    public function __construct(private readonly CartManagerContract $carts) {}

    public function show(Request $request): JsonResponse
    {
        $cartToken = $this->resolveCartToken($request);
        $request->headers->set('X-Cart-Token', $cartToken);

        $summary = $this->carts->summary($request);

        return ApiResponse::success($summary->toArray(), meta: [
            'cart_token' => $cartToken,
        ])->withHeaders([
            'X-Cart-Token' => $cartToken,
        ]);
    }

    public function storeItem(StoreCartItemRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $cartToken = $this->resolveCartToken($request);
        $request->headers->set('X-Cart-Token', $cartToken);

        try {
            $summary = $this->carts->add(
                $request,
                $validated['variant_id'],
                (string) $validated['quantity'],
            );
        } catch (CartException $exception) {
            return ApiResponse::error($exception->getMessage(), 422, code: 'cart_error');
        }

        return ApiResponse::success($summary->toArray(), meta: ['cart_token' => $cartToken])
            ->withHeaders(['X-Cart-Token' => $cartToken]);
    }

    public function updateItem(Request $request, string $itemId): JsonResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'numeric', 'min:0.001', 'max:999'],
        ]);

        $cartToken = $this->resolveCartToken($request);
        $request->headers->set('X-Cart-Token', $cartToken);

        try {
            $summary = $this->carts->update($request, $itemId, (string) $validated['quantity']);
        } catch (CartException $exception) {
            return ApiResponse::error($exception->getMessage(), 422, code: 'cart_error');
        }

        return ApiResponse::success($summary->toArray(), meta: ['cart_token' => $cartToken])
            ->withHeaders(['X-Cart-Token' => $cartToken]);
    }

    public function destroyItem(Request $request, string $itemId): JsonResponse
    {
        $cartToken = $this->resolveCartToken($request);
        $request->headers->set('X-Cart-Token', $cartToken);

        try {
            $summary = $this->carts->remove($request, $itemId);
        } catch (CartException $exception) {
            return ApiResponse::error($exception->getMessage(), 422, code: 'cart_error');
        }

        return ApiResponse::success($summary->toArray(), meta: ['cart_token' => $cartToken])
            ->withHeaders(['X-Cart-Token' => $cartToken]);
    }

    public function applyCoupon(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:64'],
        ]);

        $cartToken = $this->resolveCartToken($request);
        $request->headers->set('X-Cart-Token', $cartToken);

        try {
            $summary = $this->carts->applyCoupon($request, $validated['code']);
        } catch (CartException $exception) {
            return ApiResponse::error($exception->getMessage(), 422, code: 'cart_error');
        }

        return ApiResponse::success($summary->toArray(), meta: ['cart_token' => $cartToken])
            ->withHeaders(['X-Cart-Token' => $cartToken]);
    }

    public function removeCoupon(Request $request): JsonResponse
    {
        $cartToken = $this->resolveCartToken($request);
        $request->headers->set('X-Cart-Token', $cartToken);

        $summary = $this->carts->removeCoupon($request);

        return ApiResponse::success($summary->toArray(), meta: ['cart_token' => $cartToken])
            ->withHeaders(['X-Cart-Token' => $cartToken]);
    }

    private function resolveCartToken(Request $request): string
    {
        $header = $request->header('X-Cart-Token');

        if (is_string($header) && strlen($header) >= 32) {
            return $header;
        }

        return Str::random(64);
    }
}
