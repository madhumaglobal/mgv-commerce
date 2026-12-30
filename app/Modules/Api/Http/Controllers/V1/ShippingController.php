<?php

namespace App\Modules\Api\Http\Controllers\V1;

use App\Core\Support\Money;
use App\Http\Controllers\Controller;
use App\Modules\Api\Http\Resources\ShipmentResource;
use App\Modules\Api\Support\ApiMoney;
use App\Modules\Api\Support\ApiQuery;
use App\Modules\Api\Support\ApiResponse;
use App\Modules\Shipping\Contracts\ShippingEstimateContract;
use App\Modules\Shipping\Data\ShippingQuoteRequest;
use App\Modules\Shipping\Models\Shipment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShippingController extends Controller
{
    public function __construct(private readonly ShippingEstimateContract $shipping) {}

    public function methods(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'country' => ['required', 'string', 'size:2'],
            'state' => ['nullable', 'string', 'max:120'],
            'subtotal' => ['required', 'string'],
        ]);

        $quote = new ShippingQuoteRequest(
            subtotal: Money::of($validated['subtotal']),
            countryCode: strtoupper($validated['country']),
            stateCode: isset($validated['state']) ? strtoupper((string) $validated['state']) : null,
        );

        $methods = $this->shipping->availableMethods($quote);

        return ApiResponse::success(array_map(fn ($estimate) => [
            'amount' => ApiMoney::format($estimate->amount),
            'label' => $estimate->label,
            'available' => $estimate->available,
            'method_id' => $estimate->methodId,
            'method_code' => $estimate->methodCode,
        ], $methods));
    }

    public function index(Request $request): JsonResponse
    {
        $query = Shipment::query();

        if ($request->filled('order_id')) {
            $query->where('order_id', $request->string('order_id')->toString());
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        ApiQuery::applySort($query, $request, [
            'created_at' => 'created_at',
            'shipped_at' => 'shipped_at',
        ], '-created_at');

        $paginator = $query->paginate(ApiQuery::perPage($request));

        return ApiResponse::success(ShipmentResource::collection($paginator));
    }

    public function show(Shipment $shipment): JsonResponse
    {
        return ApiResponse::success(new ShipmentResource($shipment));
    }
}
