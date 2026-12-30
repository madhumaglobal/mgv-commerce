<?php

namespace App\Modules\Api\Http\Controllers\V1;

use App\Http\Controllers\Controller;
use App\Modules\Api\Http\Resources\StoreResource;
use App\Modules\Api\Support\ApiResponse;
use App\Modules\Store\Contracts\StoreSettingsContract;
use Illuminate\Http\JsonResponse;

class StoreController extends Controller
{
    public function __construct(private readonly StoreSettingsContract $store) {}

    public function show(): JsonResponse
    {
        return ApiResponse::success(new StoreResource($this->store->current()));
    }
}
