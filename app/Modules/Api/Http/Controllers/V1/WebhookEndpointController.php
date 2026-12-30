<?php

namespace App\Modules\Api\Http\Controllers\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Api\Enums\WebhookEventType;
use App\Modules\Api\Http\Requests\StoreWebhookEndpointRequest;
use App\Modules\Api\Http\Resources\WebhookEndpointResource;
use App\Modules\Api\Models\WebhookDelivery;
use App\Modules\Api\Models\WebhookEndpoint;
use App\Modules\Api\Support\ApiQuery;
use App\Modules\Api\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WebhookEndpointController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user() instanceof User, 403);

        $paginator = WebhookEndpoint::query()
            ->orderByDesc('created_at')
            ->paginate(ApiQuery::perPage($request));

        return ApiResponse::success(WebhookEndpointResource::collection($paginator));
    }

    public function store(StoreWebhookEndpointRequest $request): JsonResponse
    {
        abort_unless($request->user() instanceof User, 403);

        $validated = $request->validated();

        $endpoint = WebhookEndpoint::query()->create([
            'name' => $validated['name'],
            'url' => $validated['url'],
            'secret' => $validated['secret'],
            'events' => array_values(array_unique($validated['events'])),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return ApiResponse::success([
            'endpoint' => new WebhookEndpointResource($endpoint),
        ], 'Created', 201, [
            'secret_stored' => true,
        ]);
    }

    public function update(Request $request, WebhookEndpoint $webhookEndpoint): JsonResponse
    {
        abort_unless($request->user() instanceof User, 403);

        $eventValues = WebhookEventType::values();

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'url' => ['sometimes', 'required', 'url', 'max:2048'],
            'secret' => ['nullable', 'string', 'min:16', 'max:255'],
            'events' => ['sometimes', 'required', 'array', 'min:1'],
            'events.*' => ['string', Rule::in([...$eventValues, '*'])],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if (array_key_exists('name', $validated)) {
            $webhookEndpoint->name = $validated['name'];
        }

        if (array_key_exists('url', $validated)) {
            $webhookEndpoint->url = $validated['url'];
        }

        if (! empty($validated['secret'] ?? null)) {
            $webhookEndpoint->secret = $validated['secret'];
        }

        if (array_key_exists('events', $validated)) {
            $webhookEndpoint->events = array_values(array_unique($validated['events']));
        }

        if ($request->has('is_active')) {
            $webhookEndpoint->is_active = $request->boolean('is_active');
        }

        $webhookEndpoint->save();

        return ApiResponse::success(new WebhookEndpointResource($webhookEndpoint->fresh()));
    }

    public function destroy(Request $request, WebhookEndpoint $webhookEndpoint): JsonResponse
    {
        abort_unless($request->user() instanceof User, 403);

        $webhookEndpoint->delete();

        return ApiResponse::noContent();
    }

    public function deliveries(Request $request, WebhookEndpoint $webhookEndpoint): JsonResponse
    {
        abort_unless($request->user() instanceof User, 403);

        $paginator = WebhookDelivery::query()
            ->where('webhook_endpoint_id', $webhookEndpoint->id)
            ->orderByDesc('created_at')
            ->paginate(ApiQuery::perPage($request));

        return ApiResponse::success($paginator->through(fn (WebhookDelivery $delivery) => [
            'id' => $delivery->id,
            'event_type' => $delivery->event_type,
            'event_id' => $delivery->event_id,
            'status' => $delivery->status?->value,
            'attempt_count' => (int) $delivery->attempt_count,
            'response_status' => $delivery->response_status,
            'delivered_at' => $delivery->delivered_at?->toIso8601String(),
            'created_at' => $delivery->created_at?->toIso8601String(),
        ]));
    }
}
