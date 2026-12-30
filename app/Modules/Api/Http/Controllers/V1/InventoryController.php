<?php

namespace App\Modules\Api\Http\Controllers\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Api\Http\Resources\InventoryItemResource;
use App\Modules\Api\Support\ApiQuery;
use App\Modules\Api\Support\ApiResponse;
use App\Modules\Inventory\Contracts\InventoryStockContract;
use App\Modules\Inventory\Models\InventoryItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InventoryController extends Controller
{
    public function __construct(private readonly InventoryStockContract $stock) {}

    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user() instanceof User, 403);

        $query = InventoryItem::query();

        if ($request->filled('sku')) {
            $sku = $request->string('sku')->toString();
            $query->where('sku', 'like', '%'.$sku.'%');
        }

        ApiQuery::applySort($query, $request, [
            'sku' => 'sku',
            'updated_at' => 'updated_at',
        ], 'sku');

        $paginator = $query->paginate(ApiQuery::perPage($request));

        return ApiResponse::success(InventoryItemResource::collection($paginator));
    }

    public function show(Request $request, string $variantId): JsonResponse
    {
        abort_unless($request->user() instanceof User, 403);

        $item = $this->stock->itemForVariant($variantId);

        if (! $item instanceof InventoryItem) {
            return ApiResponse::error('Inventory item not found.', 404, code: 'not_found');
        }

        return ApiResponse::success(new InventoryItemResource($item));
    }
}
