<?php

namespace App\Modules\Api\Services;

use App\Modules\Api\Contracts\WebhookDispatcherContract;
use App\Modules\Api\Enums\WebhookDeliveryStatus;
use App\Modules\Api\Enums\WebhookEventType;
use App\Modules\Api\Jobs\DeliverWebhookJob;
use App\Modules\Api\Models\WebhookDelivery;
use App\Modules\Api\Models\WebhookEndpoint;
use Illuminate\Support\Str;

class WebhookDispatcher implements WebhookDispatcherContract
{
    public function dispatch(WebhookEventType|string $eventType, array $data, ?string $eventId = null): void
    {
        $type = $eventType instanceof WebhookEventType ? $eventType->value : $eventType;
        $eventId ??= (string) Str::ulid();

        $payload = [
            'id' => $eventId,
            'type' => $type,
            'created_at' => now()->toIso8601String(),
            'data' => $data,
        ];

        $maxAttempts = (int) config('mgv_api.webhooks.max_attempts', 8);

        WebhookEndpoint::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->each(function (WebhookEndpoint $endpoint) use ($type, $eventId, $payload, $maxAttempts): void {
                if (! $endpoint->listensFor($type)) {
                    return;
                }

                $delivery = WebhookDelivery::query()->firstOrCreate(
                    [
                        'webhook_endpoint_id' => $endpoint->id,
                        'event_id' => $eventId,
                    ],
                    [
                        'event_type' => $type,
                        'payload' => $payload,
                        'status' => WebhookDeliveryStatus::Pending,
                        'attempt_count' => 0,
                        'max_attempts' => $maxAttempts,
                        'next_retry_at' => now(),
                    ]
                );

                // Duplicate event for this endpoint — skip re-queueing if already delivered.
                if ($delivery->wasRecentlyCreated || $delivery->status === WebhookDeliveryStatus::Pending) {
                    DeliverWebhookJob::dispatch($delivery->id)->afterCommit();
                }
            });
    }
}
