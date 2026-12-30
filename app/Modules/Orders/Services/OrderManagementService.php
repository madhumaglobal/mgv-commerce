<?php

namespace App\Modules\Orders\Services;

use App\Core\Support\Money;
use App\Core\Support\Quantity;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Services\VariantPickerService;
use App\Modules\Inventory\Contracts\InventoryFulfillmentContract;
use App\Modules\Inventory\Exceptions\InventoryException;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Exceptions\OrderException;
use App\Modules\Orders\Mail\OrderCancelledMail;
use App\Modules\Orders\Mail\OrderPlacedMail;
use App\Modules\Orders\Mail\OrderRefundedMail;
use App\Modules\Orders\Mail\OrderStatusUpdatedMail;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderNote;
use App\Modules\Payments\Contracts\PaymentProcessorContract;
use App\Modules\Payments\Enums\PaymentMethod;
use App\Modules\Payments\Enums\PaymentStatus;
use App\Modules\Shipping\Contracts\ShipmentManagementContract;
use App\Modules\Shipping\Enums\ShipmentStatus;
use App\Modules\Shipping\Models\Shipment;
use App\Modules\Shipping\Providers\ManualShippingProvider;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class OrderManagementService
{
    public function __construct(
        private readonly OrderNumberGenerator $numbers,
        private readonly OrderStatusService $statuses,
        private readonly PaymentProcessorContract $payments,
        private readonly InvoiceService $invoices,
        private readonly InventoryFulfillmentContract $inventory,
        private readonly ShipmentManagementContract $shipmentManagement,
        private readonly VariantPickerService $variants,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function createManual(array $payload, ?string $adminId = null): Order
    {
        return DB::transaction(function () use ($payload, $adminId) {
            $currency = strtoupper((string) ($payload['currency'] ?? 'USD'));
            $items = $payload['items'] ?? [];
            if (! is_array($items) || $items === []) {
                throw new OrderException('At least one line item is required.');
            }

            $lineRows = [];
            $stockLines = [];
            $subtotal = Money::zero();
            $variants = $this->variants->find(collect($items)->pluck('variant_id')->filter()->map(fn ($id) => (string) $id)->values()->all());

            foreach ($items as $item) {
                $qty = Quantity::of($item['quantity'] ?? 1);
                if (! Quantity::isPositive($qty)) {
                    throw new OrderException('Quantity must be greater than zero.');
                }

                $product = null;
                $quantityUnit = null;
                if (filled($item['variant_id'] ?? null)) {
                    $variant = $variants->get((string) $item['variant_id']);
                    if (! $variant) {
                        throw new OrderException('One of the items is no longer for sale. Remove it and try again.');
                    }

                    try {
                        $qty = $variant->normalizedQuantity($qty);
                    } catch (\InvalidArgumentException $exception) {
                        throw new OrderException($exception->getMessage(), 0, $exception);
                    }

                    $product = $variant->product;
                    $quantityUnit = $variant->quantityUnit();
                    $item = [
                        ...$item,
                        'product_id' => $variant->product_id,
                        'product_variant_id' => $variant->id,
                        'name' => $variant->product->name,
                        'variant_name' => $variant->name,
                        'sku' => $variant->sku,
                        'tax_class' => strtolower(trim((string) $variant->product->tax_class)) ?: 'standard',
                    ];
                    $stockLines[] = ['variant_id' => (string) $variant->id, 'quantity' => $qty, 'name' => $this->variants->label($variant)];
                }
                $unit = Money::of((string) ($item['unit_price'] ?? '0'));
                $lineTotal = Money::multiply($unit, $qty);
                $subtotal = Money::add($subtotal, $lineTotal);

                if (! $product && filled($item['product_id'] ?? null)) {
                    $product = Product::query()->find($item['product_id']);
                }

                $lineRows[] = [
                    'product_id' => $product?->id,
                    'product_variant_id' => $item['product_variant_id'] ?? null,
                    'name' => (string) ($item['name'] ?? $product?->name ?? 'Custom item'),
                    'variant_name' => $item['variant_name'] ?? null,
                    'sku' => $item['sku'] ?? $product?->sku,
                    'quantity' => $qty,
                    'unit_price' => $unit,
                    'line_total' => $lineTotal,
                    'tax_class' => $item['tax_class'] ?? null,
                    'tax_rate' => Money::of((string) ($item['tax_rate'] ?? '0')),
                    'tax_amount' => Money::of((string) ($item['tax_amount'] ?? '0')),
                    'tax_snapshot' => [
                        'rate' => (string) ($item['tax_rate'] ?? '0'),
                        'amount' => (string) ($item['tax_amount'] ?? '0'),
                        'frozen' => true,
                    ],
                    'product_snapshot' => [
                        'name' => (string) ($item['name'] ?? $product?->name ?? 'Custom item'),
                        'sku' => $item['sku'] ?? $product?->sku,
                        'unit_price' => $unit,
                        'unit' => $quantityUnit,
                        'source' => 'manual',
                    ],
                ];
            }

            $discount = Money::of((string) ($payload['discount_total'] ?? '0'));
            $tax = Money::of((string) ($payload['tax_total'] ?? '0'));
            $shipping = Money::of((string) ($payload['shipping_total'] ?? '0'));
            $grand = Money::add(Money::subtract($subtotal, $discount), $tax, $shipping);

            $billing = $payload['billing_address'] ?? [];
            $shippingAddress = $payload['shipping_address'] ?? $billing;
            $customerName = (string) ($payload['customer_name'] ?? $billing['name'] ?? 'Guest');
            $email = (string) ($payload['email'] ?? '');

            $order = Order::query()->create([
                'number' => $this->numbers->next(),
                'placement_key' => 'manual-'.Str::ulid(),
                'customer_id' => $payload['customer_id'] ?? null,
                'email' => $email,
                'phone' => $payload['phone'] ?? ($billing['phone'] ?? null),
                'customer_name' => $customerName,
                'customer_snapshot' => [
                    'name' => $customerName,
                    'email' => $email,
                    'phone' => $payload['phone'] ?? null,
                    'customer_id' => $payload['customer_id'] ?? null,
                    'captured_at' => now()->toIso8601String(),
                ],
                'billing_address' => $billing,
                'shipping_address' => $shippingAddress,
                'shipping_same_as_billing' => (bool) ($payload['shipping_same_as_billing'] ?? true),
                'status' => OrderStatus::Processing,
                'currency' => $currency,
                'subtotal' => $subtotal,
                'discount_total' => $discount,
                'coupon_code' => $payload['coupon_code'] ?? null,
                'coupon_snapshot' => filled($payload['coupon_code'] ?? null) ? [
                    'code' => $payload['coupon_code'],
                    'amount' => $discount,
                    'source' => 'manual',
                ] : null,
                'tax_total' => $tax,
                'shipping_total' => $shipping,
                'grand_total' => $grand,
                'prices_include_tax' => (bool) ($payload['prices_include_tax'] ?? false),
                'tax_breakdown' => [
                    'total' => $tax,
                    'label' => 'Tax',
                    'enabled' => Money::compare($tax, Money::zero()) > 0,
                    'lines' => [],
                    'frozen' => true,
                    'calculated_at' => now()->toIso8601String(),
                ],
                'shipping_method_name' => $payload['shipping_method_name'] ?? 'Manual',
                'shipping_snapshot' => [
                    'amount' => $shipping,
                    'label' => $payload['shipping_method_name'] ?? 'Manual',
                    'source' => 'manual',
                    'calculated_at' => now()->toIso8601String(),
                ],
                'shipping_country_code' => $shippingAddress['country_code'] ?? null,
                'shipping_state_code' => $shippingAddress['state'] ?? null,
                'payment_method' => PaymentMethod::from((string) ($payload['payment_method'] ?? PaymentMethod::Cod->value)),
                'payment_status' => PaymentStatus::Pending,
                'notes' => $payload['notes'] ?? null,
                'admin_notes' => $payload['admin_notes'] ?? null,
                'placed_at' => now(),
            ]);

            foreach ($lineRows as $row) {
                $order->items()->create($row);
            }

            if ($stockLines !== []) {
                $this->reduceStock($order, $stockLines);
            }

            $shipment = Shipment::query()->create([
                'order_id' => $order->id,
                'sequence' => 1,
                'status' => ShipmentStatus::Pending,
                'method_name' => $order->shipping_method_name,
                'provider_key' => ManualShippingProvider::KEY,
                'provider_name' => 'Manual',
                'amount' => $order->shipping_total,
                'meta' => ['source' => 'manual'],
            ]);

            $this->shipmentManagement->ensureInitialShipmentDefaults($shipment);

            $this->statuses->recordInitial($order, 'admin', $adminId);

            if (filled($order->email)) {
                Mail::to($order->email)->queue((new OrderPlacedMail($order->fresh(['items']) ?? $order))->afterCommit());
            }

            return $order->fresh(['items', 'shipments', 'statusHistories']) ?? $order;
        });
    }

    /**
     * Manual orders are never captured by a gateway, so their stock is taken when they are created.
     *
     * @param  list<array{variant_id: string, quantity: string, name: string}>  $lines
     */
    private function reduceStock(Order $order, array $lines): void
    {
        try {
            $this->inventory->reduceForOrder($order->id, $lines);
        } catch (InventoryException $exception) {
            throw new OrderException($exception->getMessage(), 0, $exception);
        }
    }

    public function updateStatus(
        Order $order,
        OrderStatus $status,
        ?string $note = null,
        ?string $adminId = null,
    ): Order {
        $updated = $this->statuses->transition(
            $order,
            $status,
            $note,
            'admin',
            $adminId,
        );

        if (filled($updated->email)) {
            Mail::to($updated->email)->queue((new OrderStatusUpdatedMail($updated))->afterCommit());
        }

        return $updated;
    }

    public function cancel(Order $order, ?string $reason = null, ?string $actorType = 'admin', ?string $actorId = null): Order
    {
        if ($order->status === OrderStatus::Cancelled) {
            return $order;
        }

        if ($order->status === OrderStatus::Refunded) {
            throw new OrderException('Refunded orders cannot be cancelled.');
        }

        return DB::transaction(function () use ($order, $reason, $actorType, $actorId) {
            /** @var Order $locked */
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($locked->isPaid()) {
                throw new OrderException('Paid orders cannot be cancelled. Issue a refund instead.');
            }

            $updated = $this->statuses->transition(
                $locked,
                OrderStatus::Cancelled,
                $reason ?? 'Order cancelled',
                $actorType,
                $actorId,
            );

            $payment = $updated->latestPayment;
            if ($payment && $payment->isPending()) {
                $this->payments->markCancelled($payment, $reason ?? 'Order cancelled');
                $updated->forceFill(['payment_status' => PaymentStatus::Cancelled])->save();
            }

            $this->inventory->handleOrderCancelled($updated->id, $actorId);

            if (filled($updated->email)) {
                Mail::to($updated->email)->queue((new OrderCancelledMail($updated, $reason))->afterCommit());
            }

            return $updated->fresh(['payments', 'statusHistories']) ?? $updated;
        });
    }

    public function refund(Order $order, ?string $amount = null, ?string $reason = null, ?string $adminId = null): Order
    {
        return DB::transaction(function () use ($order, $amount, $reason, $adminId) {
            /** @var Order $locked */
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->with('latestPayment')->firstOrFail();

            if (in_array($locked->status, [OrderStatus::Cancelled], true)) {
                throw new OrderException('Cancelled orders cannot be refunded.');
            }

            $payment = $locked->latestPayment;
            if (! $payment || ! $payment->isCaptured()) {
                throw new OrderException('No captured payment is available to refund.');
            }

            $refundAmount = Money::of($amount ?? $locked->refundableAmount());
            if (Money::compare($refundAmount, Money::zero()) <= 0) {
                throw new OrderException('Refund amount must be greater than zero.');
            }

            if (Money::compare($refundAmount, $locked->refundableAmount()) > 0) {
                throw new OrderException('Refund amount exceeds the refundable balance.');
            }

            $result = $this->payments->refund($payment, $refundAmount, $reason);
            if (! $result->successful) {
                throw new OrderException($result->message ?? 'Refund failed.');
            }

            $payment->refresh();
            $locked->forceFill([
                'payment_status' => $payment->status,
            ])->save();

            if ($payment->status === PaymentStatus::Refunded) {
                $this->statuses->transition(
                    $locked,
                    OrderStatus::Refunded,
                    $reason ?? 'Full refund issued',
                    'admin',
                    $adminId,
                    force: true,
                );

                $this->inventory->handleOrderRefunded($locked->id, $adminId);
            }

            $fresh = $locked->fresh(['payments', 'statusHistories']) ?? $locked;

            if (filled($fresh->email)) {
                Mail::to($fresh->email)->queue((new OrderRefundedMail($fresh, $refundAmount, $reason))->afterCommit());
            }

            return $fresh;
        });
    }

    public function addNote(
        Order $order,
        string $body,
        string $visibility = OrderNote::VISIBILITY_ADMIN,
        ?string $authorType = 'admin',
        ?string $authorId = null,
    ): OrderNote {
        $body = trim($body);
        if ($body === '') {
            throw new OrderException('Note body is required.');
        }

        if (! in_array($visibility, [OrderNote::VISIBILITY_ADMIN, OrderNote::VISIBILITY_CUSTOMER], true)) {
            throw new OrderException('Invalid note visibility.');
        }

        $note = OrderNote::query()->create([
            'order_id' => $order->id,
            'visibility' => $visibility,
            'body' => $body,
            'author_type' => $authorType,
            'author_id' => $authorId,
        ]);

        if ($visibility === OrderNote::VISIBILITY_ADMIN) {
            $order->forceFill([
                'admin_notes' => trim(($order->admin_notes ? $order->admin_notes."\n" : '').$body),
            ])->save();
        }

        return $note;
    }

    public function generateInvoice(Order $order, ?string $adminId = null): Order
    {
        return $this->invoices->generate($order, $adminId);
    }
}
