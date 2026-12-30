@extends('layouts.admin')
@section('title', 'Create order')
@section('page_title', 'Create order')
@section('content')
    <x-admin.page-header title="Create order" description="Pick products and enter the price per unit. Stock is reduced and pricing is frozen when you create the order.">
        <x-slot:actions>
            <x-admin.button variant="secondary" href="{{ route('admin.orders.index') }}">Back</x-admin.button>
        </x-slot:actions>
    </x-admin.page-header>

    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $errors->first() }}</div>
    @endif

    <x-admin.card>
        <form
            method="post"
            action="{{ route('admin.orders.store') }}"
            class="space-y-4"
            data-line-items
            data-search-url="{{ route('admin.orders.products') }}"
            data-currency-symbol="{{ $store->currencySymbol }}"
            data-loading
        >
            @csrf
            <script type="application/json" data-line-initial>@json($lines)</script>
            <div class="grid gap-3 md:grid-cols-2">
                <x-admin.input label="Customer name" name="customer_name" :value="old('customer_name')" required />
                <x-admin.input label="Email" name="email" type="email" :value="old('email')" required />
                <x-admin.input label="Phone" name="phone" :value="old('phone')" />
                <x-admin.input label="Currency" name="currency" :value="old('currency', $store->currency)" required />
                <x-admin.select label="Payment method" name="payment_method" required>
                    @foreach ($paymentMethods as $method)
                        <option value="{{ $method->value }}" @selected(old('payment_method') === $method->value)>{{ $method->label() }}</option>
                    @endforeach
                </x-admin.select>
            </div>

            <h3 class="text-sm font-semibold">Billing address</h3>
            <div class="grid gap-3 md:grid-cols-2">
                <x-admin.input label="Name" name="billing_address[name]" :value="old('billing_address.name')" required />
                <x-admin.input label="Line 1" name="billing_address[line1]" :value="old('billing_address.line1')" required />
                <x-admin.input label="City" name="billing_address[city]" :value="old('billing_address.city')" required />
                <x-admin.input label="State" name="billing_address[state]" :value="old('billing_address.state')" />
                <x-admin.input label="Postal code" name="billing_address[postal_code]" :value="old('billing_address.postal_code')" required />
                <x-admin.input label="Country" name="billing_address[country_code]" :value="old('billing_address.country_code', $store->country)" required />
            </div>

            <h3 class="text-sm font-semibold">Items</h3>
            <div>
                @include('admin.partials.line-search', ['autofocus' => false])

                <div class="divide-y divide-mgv-line" data-line-rows></div>
                <p class="py-8 text-center text-sm text-mgv-muted" data-line-empty>No items yet. Search or scan to add a product.</p>
                @include('admin.partials.priced-line-template')

                <div class="flex justify-between border-t border-mgv-line pt-3 text-sm font-semibold tabular-nums"><span>Items subtotal</span><span data-total="subtotal"></span></div>
            </div>

            <div class="grid gap-3 md:grid-cols-3">
                <x-admin.input label="Discount" name="discount_total" :value="old('discount_total', '0')" />
                <x-admin.input label="Tax total" name="tax_total" :value="old('tax_total', '0')" />
                <x-admin.input label="Shipping total" name="shipping_total" :value="old('shipping_total', '0')" />
            </div>

            <x-admin.input label="Customer notes" name="notes" :value="old('notes')" />
            <x-admin.input label="Admin notes" name="admin_notes" :value="old('admin_notes')" />

            <x-admin.button type="submit">Create order</x-admin.button>
        </form>
    </x-admin.card>
@endsection
