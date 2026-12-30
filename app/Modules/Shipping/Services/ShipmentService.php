<?php

namespace App\Modules\Shipping\Services;

use App\Core\Support\Quantity;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;
use App\Modules\Shipping\Contracts\ShipmentManagementContract;
use App\Modules\Shipping\Contracts\ShippingProviderRegistryContract;
use App\Modules\Shipping\Data\ShipmentProviderRequest;
use App\Modules\Shipping\Enums\ShipmentStatus;
use App\Modules\Shipping\Exceptions\ShipmentException;
use App\Modules\Shipping\Mail\ShipmentUpdatedMail;
use App\Modules\Shipping\Models\Shipment;
use App\Modules\Shipping\Models\ShipmentItem;
use App\Modules\Shipping\Models\ShipmentStatusHistory;
use App\Modules\Shipping\Models\ShippingMethod;
use App\Modules\Shipping\Providers\ManualShippingProvider;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class ShipmentService implements ShipmentManagementContract
{
    public function __construct(
        private readonly ShippingProviderRegistryContract $providers,
    ) {}

    public function createForOrder(Order $order, array $payload, ?string $adminId = null): Shipment
    {
        if (in_array($order->status, [OrderStatus::Cancelled, OrderStatus::Refunded], true)) {
            throw new ShipmentException('Cannot create shipments for cancelled or refunded orders.');
        }

        $items = $this->normalizedItems($payload['items'] ?? []);
        if ($items === []) {
            throw new ShipmentException('Select at least one order item quantity to ship.');
        }

        return DB::transaction(function () use ($order, $payload, $adminId, $items) {
            /** @var Order $locked */
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->with('items')->firstOrFail();

            $remaining = $this->remainingQuantities($locked);
            foreach ($items as $item) {
                $available = $remaining[$item['order_item_id']] ?? Quantity::zero();
                if (Quantity::isLessThan($available, $item['quantity'])) {
                    $line = $locked->items->firstWhere('id', $item['order_item_id']);
                    throw new ShipmentException(sprintf(
                        'Cannot ship %s of "%s"; only %s remaining.',
                        Quantity::format($item['quantity']),
                        $line?->name ?? $item['order_item_id'],
                        Quantity::format($available)
                    ));
                }
            }

            $providerKey = (string) ($payload['provider_key'] ?? $this->providers->defaultKey());
            $provider = $this->providers->get($providerKey);

            $methodId = $payload['shipping_method_id'] ?? $locked->shipping_method_id;
            $methodName = $payload['method_name'] ?? null;
            if (! $methodName && filled($methodId)) {
                $methodName = ShippingMethod::query()->whereKey($methodId)->value('name');
            }
            $methodName = $methodName ?: ($locked->shipping_method_name ?: 'Shipment');

            $status = ShipmentStatus::tryFrom((string) ($payload['status'] ?? ShipmentStatus::Processing->value))
                ?? ShipmentStatus::Processing;

            $providerResult = $provider->createShipment(new ShipmentProviderRequest(
                order: $locked,
                items: $items,
                shippingMethodId: $methodId ? (string) $methodId : null,
                methodName: $methodName,
                trackingNumber: filled($payload['tracking_number'] ?? null) ? trim((string) $payload['tracking_number']) : null,
                trackingUrl: filled($payload['tracking_url'] ?? null) ? trim((string) $payload['tracking_url']) : null,
                notes: filled($payload['notes'] ?? null) ? trim((string) $payload['notes']) : null,
                meta: ['source' => 'admin'],
            ));

            if (! $providerResult->successful) {
                throw new ShipmentException($providerResult->message ?? 'Shipping provider failed to create the shipment.');
            }

            $sequence = ((int) $locked->shipments()->max('sequence')) + 1;
            $timestamps = $this->statusTimestamps($status, null, $payload);

            $shipment = Shipment::query()->create([
                'order_id' => $locked->id,
                'sequence' => max(1, $sequence),
                'shipping_method_id' => $methodId,
                'method_name' => $methodName,
                'provider_key' => $provider->key(),
                'provider_name' => filled($payload['provider_name'] ?? null)
                    ? trim((string) $payload['provider_name'])
                    : $provider->name(),
                'amount' => $payload['amount'] ?? '0.0000',
                'tracking_number' => $providerResult->trackingNumber,
                'tracking_url' => $providerResult->trackingUrl,
                'shipment_date' => $timestamps['shipment_date'],
                'status' => $status,
                'shipped_at' => $timestamps['shipped_at'],
                'delivered_at' => $timestamps['delivered_at'],
                'notes' => filled($payload['notes'] ?? null) ? trim((string) $payload['notes']) : null,
                'notify_customer' => (bool) ($payload['notify_customer'] ?? false),
                'meta' => array_filter([
                    'provider_result' => $providerResult->meta,
                    'provider_reference' => $providerResult->providerReference,
                    'created_via' => 'admin',
                ]),
            ]);

            foreach ($items as $item) {
                ShipmentItem::query()->create([
                    'shipment_id' => $shipment->id,
                    'order_item_id' => $item['order_item_id'],
                    'quantity' => $item['quantity'],
                ]);
            }

            $this->recordHistory($shipment, null, $status, $adminId, 'Shipment created');

            $fresh = $shipment->fresh(['items.orderItem', 'order', 'statusHistories']) ?? $shipment;

            if ($fresh->notify_customer) {
                $this->notifyCustomer($fresh);
            }

            // Intentionally does not mutate OrderStatus — fulfillment stays separate.
            return $fresh;
        });
    }

    public function update(Shipment $shipment, array $payload, ?string $adminId = null): Shipment
    {
        return DB::transaction(function () use ($shipment, $payload, $adminId) {
            /** @var Shipment $locked */
            $locked = Shipment::query()->whereKey($shipment->id)->lockForUpdate()->firstOrFail();
            $from = $locked->status;

            $status = array_key_exists('status', $payload)
                ? (ShipmentStatus::tryFrom((string) $payload['status']) ?? $locked->status)
                : $locked->status;

            $timestamps = $this->statusTimestamps($status, $locked, $payload);

            if (array_key_exists('provider_key', $payload) && filled($payload['provider_key'])) {
                $provider = $this->providers->get((string) $payload['provider_key']);
                $locked->provider_key = $provider->key();
                if (! array_key_exists('provider_name', $payload) || ! filled($payload['provider_name'])) {
                    $locked->provider_name = $provider->name();
                }
            }

            if (array_key_exists('provider_name', $payload)) {
                $locked->provider_name = filled($payload['provider_name'])
                    ? trim((string) $payload['provider_name'])
                    : $locked->provider_name;
            }

            if (array_key_exists('shipping_method_id', $payload)) {
                $locked->shipping_method_id = $payload['shipping_method_id'] ?: null;
            }

            if (array_key_exists('method_name', $payload) && filled($payload['method_name'])) {
                $locked->method_name = trim((string) $payload['method_name']);
            } elseif ($locked->isDirty('shipping_method_id') && $locked->shipping_method_id) {
                $locked->method_name = ShippingMethod::query()->whereKey($locked->shipping_method_id)->value('name')
                    ?? $locked->method_name;
            }

            if (array_key_exists('tracking_number', $payload)) {
                $locked->tracking_number = filled($payload['tracking_number'])
                    ? trim((string) $payload['tracking_number'])
                    : null;
            }

            if (array_key_exists('tracking_url', $payload)) {
                $locked->tracking_url = filled($payload['tracking_url'])
                    ? trim((string) $payload['tracking_url'])
                    : null;
            }

            if (array_key_exists('notes', $payload)) {
                $locked->notes = filled($payload['notes']) ? trim((string) $payload['notes']) : null;
            }

            $notify = array_key_exists('notify_customer', $payload)
                ? (bool) $payload['notify_customer']
                : false;

            $locked->forceFill([
                'status' => $status,
                'shipment_date' => $timestamps['shipment_date'],
                'shipped_at' => $timestamps['shipped_at'],
                'delivered_at' => $timestamps['delivered_at'],
                'notify_customer' => $notify || $locked->notify_customer,
            ])->save();

            if ($from !== $status) {
                $this->recordHistory(
                    $locked,
                    $from,
                    $status,
                    $adminId,
                    filled($payload['history_note'] ?? null) ? (string) $payload['history_note'] : 'Status updated'
                );
            } elseif ($notify) {
                $this->recordHistory($locked, $from, $status, $adminId, 'Customer notified');
            }

            $fresh = $locked->fresh(['items.orderItem', 'order', 'statusHistories']) ?? $locked;

            if ($notify) {
                $this->notifyCustomer($fresh);
            }

            return $fresh;
        });
    }

    public function remainingQuantities(Order $order): array
    {
        $order->loadMissing('items');

        $shipped = ShipmentItem::query()
            ->selectRaw('order_item_id, SUM(quantity) as qty')
            ->whereHas('shipment', function ($query) use ($order) {
                $query->where('order_id', $order->id)
                    ->where('status', '!=', ShipmentStatus::Cancelled->value);
            })
            ->groupBy('order_item_id')
            ->pluck('qty', 'order_item_id');

        $remaining = [];
        foreach ($order->items as $item) {
            $used = Quantity::of($shipped[$item->id] ?? 0);
            $remaining[$item->id] = Quantity::max('0', Quantity::subtract($item->quantity, $used));
        }

        return $remaining;
    }

    /**
     * Ensure checkout-created shipments get a history row and provider defaults.
     */
    public function ensureInitialShipmentDefaults(Shipment $shipment): void
    {
        if (! $shipment->provider_key) {
            $shipment->forceFill([
                'provider_key' => ManualShippingProvider::KEY,
                'provider_name' => $shipment->provider_name ?: 'Manual',
                'sequence' => $shipment->sequence ?: 1,
            ])->save();
        }

        if ($shipment->statusHistories()->doesntExist()) {
            $this->recordHistory($shipment, null, $shipment->status, null, 'Shipment recorded at order placement');
        }
    }

    /**
     * @return list<array{order_item_id: string, quantity: string}>
     */
    private function normalizedItems(mixed $rawItems): array
    {
        if (! is_array($rawItems)) {
            return [];
        }

        $normalized = [];
        foreach ($rawItems as $row) {
            if (! is_array($row)) {
                continue;
            }
            $id = (string) ($row['order_item_id'] ?? '');
            $qty = Quantity::of($row['quantity'] ?? 0);
            if ($id === '' || ! Quantity::isPositive($qty)) {
                continue;
            }
            if (! isset($normalized[$id])) {
                $normalized[$id] = ['order_item_id' => $id, 'quantity' => Quantity::zero()];
            }
            $normalized[$id]['quantity'] = Quantity::add($normalized[$id]['quantity'], $qty);
        }

        return array_values($normalized);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{shipment_date: mixed, shipped_at: mixed, delivered_at: mixed}
     */
    private function statusTimestamps(ShipmentStatus $status, ?Shipment $existing, array $payload): array
    {
        $shipmentDate = array_key_exists('shipment_date', $payload)
            ? ($payload['shipment_date'] ? $payload['shipment_date'] : null)
            : ($existing?->shipment_date);

        $shippedAt = $existing?->shipped_at;
        $deliveredAt = $existing?->delivered_at;

        if (in_array($status, [ShipmentStatus::Shipped, ShipmentStatus::InTransit, ShipmentStatus::Delivered], true)) {
            $shippedAt = $shippedAt ?? now();
            $shipmentDate = $shipmentDate ?? $shippedAt;
        }

        if ($status === ShipmentStatus::Delivered) {
            $deliveredAt = $deliveredAt ?? now();
        } else {
            $deliveredAt = null;
        }

        if ($status === ShipmentStatus::Cancelled || $status === ShipmentStatus::Pending) {
            // Keep historical shipped_at if already set, but pending/cancelled do not imply delivery.
            if ($status === ShipmentStatus::Pending && ! $existing) {
                $shippedAt = null;
                $shipmentDate = $shipmentDate;
            }
        }

        return [
            'shipment_date' => $shipmentDate,
            'shipped_at' => $shippedAt,
            'delivered_at' => $deliveredAt,
        ];
    }

    private function recordHistory(
        Shipment $shipment,
        ?ShipmentStatus $from,
        ShipmentStatus $to,
        ?string $actorId,
        ?string $note,
    ): void {
        ShipmentStatusHistory::query()->create([
            'shipment_id' => $shipment->id,
            'from_status' => $from,
            'to_status' => $to,
            'actor_type' => $actorId ? 'admin' : 'system',
            'actor_id' => $actorId,
            'note' => $note,
        ]);
    }

    private function notifyCustomer(Shipment $shipment): void
    {
        $order = $shipment->relationLoaded('order') ? $shipment->order : $shipment->order()->first();
        if (! $order || ! filled($order->email)) {
            return;
        }

        Mail::to($order->email)->queue((new ShipmentUpdatedMail($shipment))->afterCommit());
    }
}
