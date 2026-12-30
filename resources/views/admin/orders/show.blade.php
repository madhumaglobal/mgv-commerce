@extends('layouts.admin')
@section('title', 'Order '.$order->number)
@section('page_title', 'Order '.$order->number)
@section('content')
    <x-admin.page-header :title="'Order '.$order->number" description="{{ $order->customer_name }} · {{ $order->email }}">
        <x-slot:actions>
            <x-admin.button variant="secondary" href="{{ route('admin.orders.index') }}">Back</x-admin.button>
            <x-admin.button variant="secondary" href="{{ route('admin.orders.invoice', $order) }}">Invoice</x-admin.button>
        </x-slot:actions>
    </x-admin.page-header>

    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $errors->first() }}</div>
    @endif

    <div class="grid gap-4 lg:grid-cols-3">
        <div class="space-y-4 lg:col-span-2">
            <x-admin.card title="Line items">
                <table class="admin-table">
                    <thead><tr><th>Item</th><th>Qty</th><th>Unit</th><th>Total</th></tr></thead>
                    <tbody>
                        @foreach ($order->items as $item)
                            <tr>
                                <td>
                                    <div class="font-medium">{{ $item->name }}</div>
                                    <div class="text-xs text-mgv-muted">{{ $item->sku }}</div>
                                </td>
                                <td>{{ $item->formattedQuantity() }}</td>
                                <td><x-money :amount="$item->unit_price" /></td>
                                <td><x-money :amount="$item->line_total" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <dl class="mt-4 space-y-1 text-sm">
                    <div class="flex justify-between"><dt>Subtotal</dt><dd><x-money :amount="$order->subtotal" /></dd></div>
                    <div class="flex justify-between"><dt>Discount</dt><dd><x-money :amount="$order->discount_total" /></dd></div>
                    <div class="flex justify-between"><dt>Tax (snapshot)</dt><dd><x-money :amount="$order->snapshottedTaxTotal()" /></dd></div>
                    <div class="flex justify-between"><dt>Shipping (snapshot)</dt><dd><x-money :amount="$order->shipping_total" /></dd></div>
                    <div class="flex justify-between font-semibold"><dt>Grand total</dt><dd>{{ $order->currency }} <x-money :amount="$order->grand_total" /></dd></div>
                </dl>
            </x-admin.card>

            @php
                $billingLines = \App\Modules\Orders\Support\OrderSnapshotPresenter::addressLines($order->billing_address);
                $shippingLines = \App\Modules\Orders\Support\OrderSnapshotPresenter::addressLines($order->shipping_address);
                $taxDetails = \App\Modules\Orders\Support\OrderSnapshotPresenter::taxDetails($order->tax_breakdown);
                $taxLines = \App\Modules\Orders\Support\OrderSnapshotPresenter::taxLines($order->tax_breakdown);
                $shippingDetails = \App\Modules\Orders\Support\OrderSnapshotPresenter::shippingDetails($order->shipping_snapshot);
                $couponDetails = \App\Modules\Orders\Support\OrderSnapshotPresenter::couponDetails($order->coupon_snapshot);
                $customerDetails = \App\Modules\Orders\Support\OrderSnapshotPresenter::customerDetails($order->customer_snapshot);
            @endphp
            <x-admin.card title="Addresses & snapshots">
                <div class="grid gap-4 md:grid-cols-2 text-sm">
                    <div>
                        <h4 class="mb-2 font-semibold">Billing</h4>
                        @include('admin.orders.partials.address', ['lines' => $billingLines, 'empty' => 'No billing address'])
                    </div>
                    <div>
                        <h4 class="mb-2 font-semibold">Shipping</h4>
                        @include('admin.orders.partials.address', [
                            'lines' => $shippingLines,
                            'empty' => $order->shipping_same_as_billing && $billingLines !== [] ? 'Same as billing' : 'No shipping address',
                        ])
                    </div>
                    <div>
                        <h4 class="mb-2 font-semibold">Tax snapshot</h4>
                        @include('admin.orders.partials.snapshot-rows', ['rows' => $taxDetails, 'empty' => 'No tax snapshot'])
                        @if ($taxLines !== [])
                            <ul class="mt-3 space-y-2">
                                @foreach ($taxLines as $line)
                                    <li class="rounded-lg border border-mgv-line px-3 py-2">
                                        <div class="font-medium">{{ $line['label'] }} · {{ $line['rate'] }}</div>
                                        <div class="text-xs text-mgv-muted">Taxable {{ $line['taxable'] }} · Tax {{ $line['amount'] }}@if ($line['location']) · {{ $line['location'] }}@endif</div>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                    <div class="space-y-4">
                        <div>
                            <h4 class="mb-2 font-semibold">Shipping snapshot</h4>
                            @include('admin.orders.partials.snapshot-rows', ['rows' => $shippingDetails, 'empty' => 'No shipping snapshot'])
                        </div>
                        <div>
                            <h4 class="mb-2 font-semibold">Coupon</h4>
                            @include('admin.orders.partials.snapshot-rows', ['rows' => $couponDetails, 'empty' => 'No coupon applied'])
                        </div>
                        <div>
                            <h4 class="mb-2 font-semibold">Customer</h4>
                            @include('admin.orders.partials.snapshot-rows', ['rows' => $customerDetails, 'empty' => 'No customer snapshot'])
                        </div>
                    </div>
                </div>
            </x-admin.card>

            @if (config('mgv.store.shipments_enabled', true))
            <x-admin.card title="Shipments">
                <p class="mb-4 text-xs text-mgv-muted">Shipment status is independent of order status. Partial packages are supported by shipping remaining line quantities.</p>

                @forelse ($order->shipments->sortBy('sequence') as $shipment)
                    <div class="mb-4 rounded-lg border border-mgv-line p-3 text-sm">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <div class="font-medium">Shipment #{{ $shipment->sequence }} · {{ $shipment->status->label() }}</div>
                                <div class="text-xs text-mgv-muted">
                                    {{ $shipment->provider_name ?: 'Manual' }}
                                    @if ($shipment->method_name) · {{ $shipment->method_name }} @endif
                                    @if ($shipment->tracking_number) · Tracking {{ $shipment->tracking_number }} @endif
                                </div>
                            </div>
                            <x-admin.button variant="secondary" href="{{ route('admin.shipping.shipments.show', $shipment) }}">Open</x-admin.button>
                        </div>
                        @if ($shipment->items->isNotEmpty())
                            <ul class="mt-2 space-y-1 text-xs">
                                @foreach ($shipment->items as $shipItem)
                                    <li>{{ $shipItem->orderItem?->name ?? 'Item' }} × {{ $shipItem->quantity }}</li>
                                @endforeach
                            </ul>
                        @else
                            <p class="mt-2 text-xs text-mgv-muted">Checkout placeholder — no fulfillment lines yet.</p>
                        @endif
                        @if ($shipment->notes)
                            <p class="mt-2 text-xs">Note: {{ $shipment->notes }}</p>
                        @endif
                    </div>
                @empty
                    <p class="mb-4 text-sm text-mgv-muted">No shipments yet.</p>
                @endforelse

                @can('shipping.manage')
                    @php
                        $hasRemaining = collect($remainingShipmentQuantities ?? [])->contains(fn ($qty) => \App\Core\Support\Quantity::isPositive($qty));
                    @endphp
                    @if ($hasRemaining)
                        <form method="post" action="{{ route('admin.shipping.orders.shipments.store', $order) }}" class="space-y-3 border-t border-mgv-line pt-4">
                            @csrf
                            <h4 class="font-semibold">Create shipment</h4>
                            @foreach ($order->items as $item)
                                @php
                                    $remaining = \App\Core\Support\Quantity::of($remainingShipmentQuantities[$item->id] ?? 0);
                                    $weight = $item->soldByWeight();
                                @endphp
                                <div class="grid gap-2 sm:grid-cols-3 items-end">
                                    <div class="sm:col-span-2 text-sm">
                                        <div class="font-medium">{{ $item->name }}</div>
                                        <div class="text-xs text-mgv-muted">Ordered {{ $item->formattedQuantity() }} · Remaining {{ \App\Core\Support\Quantity::label($remaining, $item->quantityUnit()) }}</div>
                                        <input type="hidden" name="items[{{ $loop->index }}][order_item_id]" value="{{ $item->id }}">
                                    </div>
                                    <x-admin.input label="Ship qty" :name="'items['.$loop->index.'][quantity]'" type="number" :value="old('items.'.$loop->index.'.quantity', \App\Core\Support\Quantity::format($remaining, $weight))" min="0" :max="$remaining" step="{{ $weight ? '0.001' : '1' }}" />
                                </div>
                            @endforeach

                            <div class="grid gap-3 md:grid-cols-2">
                                <div>
                                    <label class="mb-1 block text-sm font-medium" for="provider_key">Provider</label>
                                    <select id="provider_key" name="provider_key" class="admin-input">
                                        @foreach ($shippingProviders as $provider)
                                            <option value="{{ $provider->key() }}">{{ $provider->name() }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <x-admin.input label="Provider display name" name="provider_name" :value="old('provider_name')" placeholder="Optional override" />
                                <div>
                                    <label class="mb-1 block text-sm font-medium" for="shipping_method_id">Shipping method</label>
                                    <select id="shipping_method_id" name="shipping_method_id" class="admin-input">
                                        <option value="">Order method / custom</option>
                                        @foreach ($shippingMethods as $method)
                                            <option value="{{ $method->id }}" @selected(old('shipping_method_id', $order->shipping_method_id) === $method->id)>{{ $method->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <x-admin.input label="Method name override" name="method_name" :value="old('method_name', $order->shipping_method_name)" />
                                <x-admin.input label="Tracking number" name="tracking_number" :value="old('tracking_number')" />
                                <x-admin.input label="Tracking URL" name="tracking_url" type="url" :value="old('tracking_url')" />
                                <x-admin.input label="Shipment date" name="shipment_date" type="date" :value="old('shipment_date')" />
                                <div>
                                    <label class="mb-1 block text-sm font-medium" for="status">Delivery status</label>
                                    <select id="status" name="status" class="admin-input" required>
                                        @foreach ($shipmentStatuses as $status)
                                            <option value="{{ $status->value }}" @selected(old('status', 'processing') === $status->value)>{{ $status->label() }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium" for="notes">Shipment notes</label>
                                <textarea id="notes" name="notes" rows="2" class="admin-input">{{ old('notes') }}</textarea>
                            </div>
                            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="notify_customer" value="1" @checked(old('notify_customer'))> Email customer</label>
                            <x-admin.button type="submit">Create shipment</x-admin.button>
                        </form>
                    @else
                        <p class="text-sm text-mgv-muted">All line quantities are allocated to active shipments.</p>
                    @endif
                @endcan
            </x-admin.card>
            @endif

            <x-admin.card title="Payment history">
                @forelse ($order->payments as $payment)
                    <div class="mb-4 rounded-lg border border-mgv-line p-3 text-sm">
                        <div class="font-medium">{{ $payment->method?->label() }} · {{ $payment->status->label() }} · <x-money :amount="$payment->amount" /></div>
                        <div class="text-xs text-mgv-muted">Gateway {{ $payment->gateway }} · Ref {{ $payment->transaction_reference }} · Refunded <x-money :amount="$payment->refunded_amount" /></div>
                        <ul class="mt-2 space-y-1 text-xs">
                            @foreach ($payment->events as $event)
                                <li>{{ $event->created_at?->toDateTimeString() }} — {{ $event->type->value }}: {{ $event->message }}</li>
                            @endforeach
                        </ul>
                    </div>
                @empty
                    <p class="text-sm text-mgv-muted">No payments recorded.</p>
                @endforelse
            </x-admin.card>
        </div>

        <div class="space-y-4">
            <x-admin.card title="Status">
                <dl class="mb-4 space-y-1 text-sm">
                    <div class="flex justify-between"><dt>Order</dt><dd>{{ $order->status->label() }}</dd></div>
                    <div class="flex justify-between"><dt>Payment</dt><dd>{{ $order->payment_status->label() }}</dd></div>
                    @if (config('mgv.store.shipments_enabled', true))
                        <div class="flex justify-between"><dt>Shipment</dt><dd>{{ $order->shipmentStatus()?->label() ?? '—' }}</dd></div>
                    @endif
                    <div class="flex justify-between"><dt>Invoice</dt><dd>{{ $order->invoice_number ?? 'Not generated' }}</dd></div>
                </dl>

                @can('orders.manage')
                    <form method="post" action="{{ route('admin.orders.status', $order) }}" class="mb-3 space-y-2">
                        @csrf @method('PUT')
                        <x-admin.select label="Update status" name="status" required>
                            @foreach ($statuses as $status)
                                <option value="{{ $status->value }}" @selected($order->status === $status)>{{ $status->label() }}</option>
                            @endforeach
                        </x-admin.select>
                        <x-admin.input label="Note" name="note" />
                        <x-admin.button type="submit">Save status</x-admin.button>
                    </form>

                    @if ($order->status !== \App\Modules\Orders\Enums\OrderStatus::Cancelled)
                        <form method="post" action="{{ route('admin.orders.cancel', $order) }}" class="mb-3">
                            @csrf
                            <x-admin.input label="Cancel reason" name="reason" />
                            <x-admin.button type="submit" variant="danger">Cancel order</x-admin.button>
                        </form>
                    @endif
                @endcan

                @can('orders.refund')
                    <form method="post" action="{{ route('admin.orders.refund', $order) }}" class="space-y-2">
                        @csrf
                        <x-admin.input label="Refund amount (blank = full remaining)" name="amount" inputmode="decimal" />
                        <x-admin.input label="Reason" name="reason" />
                        <x-admin.button type="submit" variant="secondary">Issue refund</x-admin.button>
                    </form>
                @endcan
            </x-admin.card>

            <x-admin.card title="Status history">
                <ul class="space-y-2 text-sm">
                    @foreach ($order->statusHistories as $history)
                        <li>
                            <div class="font-medium">{{ $history->from_status?->label() ?? '—' }} → {{ $history->to_status->label() }}</div>
                            <div class="text-xs text-mgv-muted">{{ $history->created_at?->toDateTimeString() }} · {{ $history->note }}</div>
                        </li>
                    @endforeach
                </ul>
            </x-admin.card>

            <x-admin.card title="Notes">
                <p class="mb-2 text-sm"><span class="font-medium">Customer note:</span> {{ $order->notes ?: '—' }}</p>
                <p class="mb-4 text-sm"><span class="font-medium">Admin notes:</span> {{ $order->admin_notes ?: '—' }}</p>
                <ul class="mb-4 space-y-2 text-sm">
                    @foreach ($order->orderNotes as $note)
                        <li class="rounded border border-mgv-line p-2">
                            <div class="text-xs uppercase text-mgv-muted">{{ $note->visibility }}</div>
                            <div>{{ $note->body }}</div>
                        </li>
                    @endforeach
                </ul>
                @can('orders.manage')
                    <form method="post" action="{{ route('admin.orders.notes.store', $order) }}" class="space-y-2">
                        @csrf
                        <textarea name="body" class="admin-input" rows="3" required placeholder="Add note"></textarea>
                        <x-admin.select label="Visibility" name="visibility" required>
                            <option value="admin">Admin only</option>
                            <option value="customer">Customer visible</option>
                        </x-admin.select>
                        <x-admin.button type="submit">Add note</x-admin.button>
                    </form>
                @endcan
            </x-admin.card>
        </div>
    </div>
@endsection
