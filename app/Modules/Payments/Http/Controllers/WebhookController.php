<?php

namespace App\Modules\Payments\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Checkout\Services\CheckoutService;
use App\Modules\Payments\Contracts\PaymentProcessorContract;
use App\Modules\Payments\Exceptions\PaymentGatewayNotFoundException;
use App\Modules\Payments\Exceptions\PaymentProcessingException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Thin HTTP adapter — all business rules live in PaymentProcessor.
 */
class WebhookController extends Controller
{
    public function __construct(
        private readonly PaymentProcessorContract $processor,
        private readonly CheckoutService $checkout,
    ) {}

    public function __invoke(Request $request, string $gateway): JsonResponse
    {
        try {
            $result = $this->processor->handleWebhook($gateway, $request);
        } catch (PaymentGatewayNotFoundException|PaymentProcessingException $exception) {
            return response()->json(['message' => $exception->getMessage()], 404);
        }

        if ($result->handled && ! $result->duplicate && $result->transactionReference && $result->paymentStatus) {
            $payment = $this->processor->findByTransactionReference($result->transactionReference);
            if ($payment?->order) {
                $this->checkout->applyPaymentOutcome($payment->order, $result->paymentStatus);
            }
        }

        return response()->json([
            'handled' => $result->handled,
            'duplicate' => $result->duplicate,
            'delivery_id' => $result->deliveryId,
            'message' => $result->message,
        ], $result->httpStatus);
    }
}
