<?php

namespace App\Core\Logging;

use App\Core\Models\ActivityLog;
use Illuminate\Support\Facades\Log;
use Throwable;

class ActivityLogger
{
    /**
     * @param  array<string, mixed>  $context
     */
    public function log(string $action, array $context = [], ?string $description = null): void
    {
        $payload = [
            'action' => $action,
            'description' => $description,
            'context' => $context,
            'logged_at' => now()->toIso8601String(),
        ];

        Log::channel($this->channel())->info($description ?? $action, $payload);

        if (! config('mgv.activity.database', true)) {
            return;
        }

        try {
            ActivityLog::query()->create([
                'action' => $action,
                'description' => $description,
                'context' => $context,
                'causer_type' => $context['causer_type'] ?? null,
                'causer_id' => $context['causer_id'] ?? null,
            ]);
        } catch (Throwable) {
            // Database may be unavailable during early boot or before migrations.
            // Channel logging above remains the durable fallback.
        }
    }

    private function channel(): string
    {
        return (string) config('mgv.activity.channel', 'mgv');
    }
}
