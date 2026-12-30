<?php

namespace App\Modules\Api\Services;

use App\Modules\Api\Models\WebhookEndpoint;
use App\Modules\Api\Models\WebhookInboundReceipt;
use App\Modules\Api\Support\WebhookSignature;
use Illuminate\Support\Facades\DB;

class WebhookInboundGuard
{
    /**
     * Verify MGV outbound-style signatures for inbound test/consumer endpoints.
     */
    public function verifySignature(string $payload, string $signatureHeader, string $secret): bool
    {
        return WebhookSignature::verify($payload, $secret, $signatureHeader);
    }

    /**
     * @return bool true when this is the first time the event is processed
     */
    public function claimOnce(string $source, string $eventId, string $payloadHash, ?string $eventType = null): bool
    {
        return DB::transaction(function () use ($source, $eventId, $payloadHash, $eventType) {
            $existing = WebhookInboundReceipt::query()
                ->where('source', $source)
                ->where('event_id', $eventId)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                return false;
            }

            WebhookInboundReceipt::query()->create([
                'source' => $source,
                'event_id' => $eventId,
                'event_type' => $eventType,
                'payload_hash' => $payloadHash,
                'processed_at' => now(),
            ]);

            return true;
        });
    }

    public function resolveEndpointSecret(string $endpointId): ?string
    {
        $endpoint = WebhookEndpoint::query()->find($endpointId);

        return $endpoint?->plainSecret();
    }
}
