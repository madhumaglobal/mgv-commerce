<?php

namespace App\Modules\Api\Contracts;

use App\Modules\Api\Enums\WebhookEventType;

interface WebhookDispatcherContract
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function dispatch(WebhookEventType|string $eventType, array $data, ?string $eventId = null): void;
}
