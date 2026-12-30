<?php

namespace App\Modules\Api\Http\Controllers\V1;

use App\Core\Support\Money;
use App\Http\Controllers\Controller;
use App\Modules\Api\Http\Resources\CouponResource;
use App\Modules\Api\Support\ApiQuery;
use App\Modules\Api\Support\ApiResponse;
use App\Modules\Promotions\Contracts\CouponApplicatorContract;
use App\Modules\Promotions\Models\Coupon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class CouponController extends Controller
{
    public function __construct(private readonly CouponApplicatorContract $applicator) {}

    public function index(Request $request): JsonResponse
    {
        $query = Coupon::query();

        if ($request->filled('q')) {
            $term = '%'.$request->string('q')->toString().'%';
            $query->where(function ($inner) use ($term) {
                $inner->where('code', 'like', $term)
                    ->orWhere('name', 'like', $term);
            });
        }

        ApiQuery::applySort($query, $request, [
            'code' => 'code',
            'created_at' => 'created_at',
        ], 'code');

        $paginator = $query->paginate(ApiQuery::perPage($request));

        return ApiResponse::success(CouponResource::collection($paginator));
    }

    public function show(Coupon $coupon): JsonResponse
    {
        return ApiResponse::success(new CouponResource($coupon));
    }

    public function preview(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:64'],
            'subtotal' => ['required', 'string'],
        ]);

        try {
            $discount = $this->applicator->apply(
                $validated['code'],
                Money::of($validated['subtotal']),
            );
        } catch (InvalidArgumentException $exception) {
            return ApiResponse::error($exception->getMessage(), 422, code: 'coupon_invalid');
        }

        return ApiResponse::success($discount->toArray());
    }
}
