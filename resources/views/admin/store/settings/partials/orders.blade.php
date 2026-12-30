<x-admin.card title="Order settings">
    <form method="post" action="{{ route('admin.store.settings.update', 'orders') }}" data-loading>
        @csrf @method('PUT')
        @php $orders = $data['orders']; @endphp
        <label class="mb-3 flex items-center gap-2 text-sm"><input type="checkbox" name="guest_checkout" value="1" @checked(old('guest_checkout', $orders['guest_checkout']))> Allow guest checkout</label>
        <label class="mb-3 flex items-center gap-2 text-sm"><input type="checkbox" name="auto_confirm_orders" value="1" @checked(old('auto_confirm_orders', $orders['auto_confirm_orders']))> Auto-confirm orders</label>
        <label class="mb-3 flex items-center gap-2 text-sm"><input type="checkbox" name="allow_reorder" value="1" @checked(old('allow_reorder', $orders['allow_reorder'] ?? false))> Allow reorder</label>
        <label class="mb-3 flex items-center gap-2 text-sm"><input type="checkbox" name="allow_cod" value="1" @checked(old('allow_cod', $orders['allow_cod'] ?? true))> Allow cash on delivery</label>
        <label class="mb-3 flex items-center gap-2 text-sm"><input type="checkbox" name="allow_card" value="1" @checked(old('allow_card', $orders['allow_card'] ?? true))> Allow card payment</label>
        <label class="mb-3 flex items-center gap-2 text-sm"><input type="checkbox" name="allow_razorpay" value="1" @checked(old('allow_razorpay', $orders['allow_razorpay'] ?? true))> Allow Razorpay</label>
        <label class="mb-3 flex items-center gap-2 text-sm"><input type="checkbox" name="allow_stripe" value="1" @checked(old('allow_stripe', $orders['allow_stripe'] ?? true))> Allow Stripe</label>
        <label class="mb-4 flex items-start gap-2 text-sm">
            <input type="checkbox" name="shipments_enabled" value="1" class="mt-1" @checked($errors->any() ? old('shipments_enabled') : ($orders['shipments_enabled'] ?? true))>
            <span>
                Enable shipments
                <span class="block text-mgv-muted">Shows shipment status, tracking, and fulfillment on the order page. Turn this off if the store does not ship orders.</span>
            </span>
        </label>
        <x-admin.input label="Minimum order amount" name="minimum_order_amount" type="number" :value="old('minimum_order_amount', \App\Core\Support\Money::input($orders['minimum_order_amount']))" step="0.01" min="0" required />
        <x-admin.input label="Order number prefix" name="order_number_prefix" :value="old('order_number_prefix', $orders['order_number_prefix'])" required />
        <x-admin.input label="Order number format" name="order_number_format" :value="old('order_number_format', $orders['order_number_format'] ?? '{prefix}{ymd}-{rand}')" help="Tokens: {prefix} {date} {ymd} {seq} {rand} {ulid}" required />
        <x-admin.input label="Invoice number prefix" name="invoice_number_prefix" :value="old('invoice_number_prefix', $orders['invoice_number_prefix'] ?? 'INV-')" required />
        <x-admin.input label="Invoice number format" name="invoice_number_format" :value="old('invoice_number_format', $orders['invoice_number_format'] ?? '{prefix}{ymd}-{rand}')" required />
        <x-admin.button type="submit">Save order settings</x-admin.button>
    </form>
</x-admin.card>
