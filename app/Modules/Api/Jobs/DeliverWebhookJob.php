<?php

namespace App\Modules\Api\Jobs;

use App\Modules\Api\Enums\WebhookDeliveryStatus;
use App\Modules\Api\Models\WebhookDelivery;
use App\Modules\Api\Support\WebhookSignature;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Throwable;

class DeliverWebhookJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public function __construct(public readonly string $deliveryId) {}

    public function handle(): void
    {
        $delivery = WebhookDelivery::query()->with('endpoint')->find($this->deliveryId);

        if (! $delivery || $delivery->status === WebhookDeliveryStatus::Delivered) {
            return;
        }

        $endpoint = $delivery->endpoint;

        if (! $endpoint || ! $endpoint->is_active) {
            $delivery->forceFill([
                'status' => WebhookDeliveryStatus::Discarded,
                'last_error' => 'Endpoint missing or inactive.',
            ])->save();

            return;
        }

        $body = json_encode($delivery->payload, JSON_THROW_ON_ERROR);
        $timestamp = time();
        $signature = WebhookSignature::sign($body, $endpoint->plainSecret(), $timestamp);
        $cfg = config('mgv_api.webhooks');

        $delivery->increment('attempt_count');
        $delivery->refresh();

        try {
            $response = Http::timeout((int) ($cfg['timeout_seconds'] ?? 10))
                ->withHeaders([
                    $cfg['signature_header'] => WebhookSignature::headerValue($signature, $timestamp),
                    $cfg['timestamp_header'] => (string) $timestamp,
                    $cfg['event_header'] => $delivery->event_type,
                    $cfg['delivery_header'] => $delivery->id,
                    'User-Agent' => $cfg['user_agent'],
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                ])
                ->withBody($body, 'application/json')
                ->post($endpoint->url);

            if ($response->successful()) {
                $delivery->forceFill([
                    'status' => WebhookDeliveryStatus::Delivered,
                    'response_status' => $response->status(),
                    'response_body' => mb_substr($response->body(), 0, 2000),
                    'last_error' => null,
                    'next_retry_at' => null,
                    'delivered_at' => now(),
                ])->save();

                return;
            }

            $this->scheduleRetry($delivery, 'HTTP '.$response->status(), $response->status(), mb_substr($response->body(), 0, 2000));
        } catch (Throwable $exception) {
            $this->scheduleRetry($delivery, $exception->getMessage());
        }
    }

    private function scheduleRetry(WebhookDelivery $delivery, string $error, ?int $status = null, ?string $body = null): void
    {
        $backoff = config('mgv_api.webhooks.retry_backoff_seconds', [60, 300, 900]);
        $attemptIndex = max(0, $delivery->attempt_count - 1);
        $delay = $backoff[$attemptIndex] ?? end($backoff) ?: 3600;

        if ($delivery->attempt_count >= $delivery->max_attempts) {
            $delivery->forceFill([
                'status' => WebhookDeliveryStatus::Failed,
                'response_status' => $status,
                'response_body' => $body,
                'last_error' => $error,
                'next_retry_at' => null,
            ])->save();

            return;
        }

        $delivery->forceFill([
            'status' => WebhookDeliveryStatus::Pending,
            'response_status' => $status,
            'response_body' => $body,
            'last_error' => $error,
            'next_retry_at' => now()->addSeconds((int) $delay),
        ])->save();

        self::dispatch($delivery->id)->delay(now()->addSeconds((int) $delay));
    }
}
