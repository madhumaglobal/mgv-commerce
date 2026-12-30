<?php

namespace App\Modules\Orders\Services;

use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Exceptions\OrderException;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderStatusHistory;
use Illuminate\Support\Facades\DB;

class OrderStatusService
{
    /**
     * @param  array<string, mixed>  $meta
     */
    public function transition(
        Order $order,
        OrderStatus $to,
        ?string $note = null,
        ?string $actorType = 'system',
        ?string $actorId = null,
        array $meta = [],
        bool $force = false,
    ): Order {
        return DB::transaction(function () use ($order, $to, $note, $actorType, $actorId, $meta, $force) {
            /** @var Order $locked */
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $from = $locked->status;

            if ($from === $to) {
                return $locked;
            }

            if (! $force && ! in_array($to, $from->allowedTransitions(), true)) {
                throw new OrderException("Cannot change order status from {$from->label()} to {$to->label()}.");
            }

            $updates = ['status' => $to];

            if ($to === OrderStatus::Cancelled) {
                $updates['cancelled_at'] = $locked->cancelled_at ?? now();
            } elseif ($to === OrderStatus::Completed) {
                $updates['completed_at'] = $locked->completed_at ?? now();
            } elseif ($to === OrderStatus::Refunded) {
                $updates['refunded_at'] = $locked->refunded_at ?? now();
            }

            $locked->forceFill($updates)->save();

            OrderStatusHistory::query()->create([
                'order_id' => $locked->id,
                'from_status' => $from,
                'to_status' => $to,
                'actor_type' => $actorType,
                'actor_id' => $actorId,
                'note' => $note,
                'meta' => $meta,
            ]);

            return $locked->fresh(['statusHistories']) ?? $locked;
        });
    }

    public function recordInitial(Order $order, ?string $actorType = 'system', ?string $actorId = null): void
    {
        OrderStatusHistory::query()->create([
            'order_id' => $order->id,
            'from_status' => null,
            'to_status' => $order->status,
            'actor_type' => $actorType,
            'actor_id' => $actorId,
            'note' => 'Order created',
            'meta' => [],
        ]);
    }
}
