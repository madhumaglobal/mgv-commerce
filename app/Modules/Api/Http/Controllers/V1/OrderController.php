<?php

namespace App\Modules\Api\Http\Controllers\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Api\Http\Resources\OrderResource;
use App\Modules\Api\Models\ApiToken;
use App\Modules\Api\Support\ApiQuery;
use App\Modules\Api\Support\ApiResponse;
use App\Modules\Customers\Models\Customer;
use App\Modules\Orders\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        /** @var ApiToken|null $token */
        $token = $request->attributes->get('api_token');

        $query = Order::query()->with('items');

        if ($user instanceof Customer) {
            $query->where('customer_id', $user->id);
        } elseif ($user instanceof User) {
            if (! $token instanceof ApiToken || ! $token->can('orders:read')) {
                return ApiResponse::error('Missing required API scope.', 403, code: 'insufficient_scope');
            }
        } else {
            return ApiResponse::error('Unauthenticated.', 401, code: 'unauthenticated');
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('q')) {
            $term = '%'.$request->string('q')->toString().'%';
            $query->where(function (Builder $inner) use ($term) {
                $inner->where('number', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('customer_name', 'like', $term);
            });
        }

        ApiQuery::applySort($query, $request, [
            'placed_at' => 'placed_at',
            'created_at' => 'created_at',
            'number' => 'number',
        ], '-placed_at');

        $paginator = $query->paginate(ApiQuery::perPage($request));

        return ApiResponse::success(OrderResource::collection($paginator));
    }

    public function show(Request $request, Order $order): JsonResponse
    {
        if (! $this->canAccessOrder($request, $order)) {
            return ApiResponse::error('Order not found.', 404, code: 'not_found');
        }

        $order->load('items');

        return ApiResponse::success(new OrderResource($order));
    }

    private function canAccessOrder(Request $request, Order $order): bool
    {
        $user = $request->user();
        /** @var ApiToken|null $token */
        $token = $request->attributes->get('api_token');

        if ($user instanceof Customer) {
            return (string) $order->customer_id === (string) $user->id;
        }

        if ($user instanceof User && $token instanceof ApiToken && $token->can('orders:read')) {
            return true;
        }

        return false;
    }
}
