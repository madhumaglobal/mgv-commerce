<?php

namespace App\Modules\Api\Http\Controllers\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Api\Http\Resources\PaymentResource;
use App\Modules\Api\Models\ApiToken;
use App\Modules\Api\Support\ApiResponse;
use App\Modules\Customers\Models\Customer;
use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Contracts\PaymentOrchestratorContract;
use App\Modules\Payments\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(private readonly PaymentOrchestratorContract $payments) {}

    public function methods(Request $request): JsonResponse
    {
        $context = array_filter([
            'amount' => $request->input('amount'),
            'shipping_zone_id' => $request->input('shipping_zone_id'),
        ]);

        $methods = $this->payments->availableMethods($context);

        return ApiResponse::success(array_map(fn ($method) => $method->value, $methods));
    }

    public function index(Request $request, Order $order): JsonResponse
    {
        if (! $this->canAccessOrder($request, $order)) {
            return ApiResponse::error('Order not found.', 404, code: 'not_found');
        }

        $payments = $order->payments()->orderByDesc('created_at')->get();

        return ApiResponse::success(PaymentResource::collection($payments));
    }

    public function show(Request $request, Payment $payment): JsonResponse
    {
        $payment->load('order');

        if (! $payment->order || ! $this->canAccessOrder($request, $payment->order)) {
            return ApiResponse::error('Payment not found.', 404, code: 'not_found');
        }

        return ApiResponse::success(new PaymentResource($payment));
    }

    private function canAccessOrder(Request $request, Order $order): bool
    {
        $user = $request->user();
        /** @var ApiToken|null $token */
        $token = $request->attributes->get('api_token');

        if ($user instanceof Customer) {
            return (string) $order->customer_id === (string) $user->id;
        }

        if ($user instanceof User && $token instanceof ApiToken && $token->can('payments:read')) {
            return true;
        }

        return false;
    }
}
