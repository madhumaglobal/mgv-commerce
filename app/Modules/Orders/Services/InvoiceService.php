<?php

namespace App\Modules\Orders\Services;

use App\Modules\Orders\Exceptions\OrderException;
use App\Modules\Orders\Models\Order;
use Illuminate\Support\Facades\DB;

class InvoiceService
{
    public function __construct(
        private readonly OrderNumberGenerator $numbers,
    ) {}

    public function generate(Order $order, ?string $adminId = null): Order
    {
        return DB::transaction(function () use ($order, $adminId) {
            /** @var Order $locked */
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (filled($locked->invoice_number)) {
                return $locked;
            }

            if (! $locked->isPaid() && $locked->payment_status?->value !== 'pending') {
                // Allow invoice for pending COD; block failed/cancelled.
                if (in_array($locked->payment_status?->value, ['failed', 'cancelled', 'refunded'], true)) {
                    throw new OrderException('Cannot generate an invoice for this payment status.');
                }
            }

            $locked->forceFill([
                'invoice_number' => $this->numbers->nextInvoiceNumber($locked),
                'invoiced_at' => now(),
            ])->save();

            $locked->orderNotes()->create([
                'visibility' => 'admin',
                'body' => 'Invoice '.$locked->invoice_number.' generated.',
                'author_type' => 'admin',
                'author_id' => $adminId,
            ]);

            return $locked->fresh() ?? $locked;
        });
    }
}
