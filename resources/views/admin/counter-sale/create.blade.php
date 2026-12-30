@extends('layouts.admin')
@section('title', 'Counter sale')
@section('page_title', 'Counter sale')
@section('content')
    <x-admin.page-header title="Counter sale" description="Sell in person at the product price or a price per unit you enter. Stock is reduced when you save." />

    <form
        method="post"
        action="{{ route('admin.counter-sale.store') }}"
        class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_320px]"
        data-line-items
        data-search-url="{{ route('admin.counter-sale.products') }}"
        data-quote-url="{{ route('admin.counter-sale.quote') }}"
        data-customer-lookup-url="{{ route('admin.counter-sale.customer') }}"
        data-currency-symbol="{{ $store->currencySymbol }}"
        data-loading
    >
        @csrf
        <input type="hidden" name="sale_key" value="{{ $saleKey }}">
        <script type="application/json" data-line-initial>@json($lines)</script>

        <x-admin.card title="Items">
            @include('admin.partials.line-search')

            <div class="divide-y divide-mgv-line" data-line-rows></div>
            <p class="py-8 text-center text-sm text-mgv-muted" data-line-empty>No items yet. Search or scan to start the sale.</p>
            <p class="mt-3 hidden text-sm text-mgv-danger" role="alert" data-line-error></p>

            @include('admin.partials.priced-line-template')
        </x-admin.card>

        <x-admin.card title="Payment" class="h-fit">
            <x-admin.input label="Discount ({{ $store->currencySymbol }})" name="discount_total" inputmode="decimal" placeholder="0.00" />

            <dl class="mb-4 space-y-1 text-sm tabular-nums">
                <div class="flex justify-between"><dt class="text-mgv-muted">Subtotal</dt><dd data-total="subtotal"></dd></div>
                <div class="flex justify-between"><dt class="text-mgv-muted">Discount</dt><dd data-total="discount_total"></dd></div>
                <div class="flex justify-between"><dt class="text-mgv-muted">{{ $store->tax['tax_label'] ?? 'Tax' }}{{ ($store->tax['prices_include_tax'] ?? false) ? ' (included)' : '' }}</dt><dd data-total="tax_total"></dd></div>
                <div class="flex justify-between border-t border-mgv-line pt-2 text-lg font-semibold"><dt>Total</dt><dd data-total="grand_total"></dd></div>
            </dl>

            <fieldset class="mb-4">
                <legend class="admin-label">Paid by</legend>
                <div class="grid grid-cols-3 gap-2">
                    @foreach ($paymentMethods as $method)
                        <label class="flex cursor-pointer items-center justify-center rounded-lg border border-mgv-line px-2 py-2 text-center text-sm font-medium has-checked:border-mgv-accent has-checked:bg-mgv-accent/10 has-checked:text-mgv-accent has-focus-visible:ring-2 has-focus-visible:ring-mgv-accent/40">
                            <input type="radio" name="payment_method" value="{{ $method->value }}" class="sr-only" required @checked(old('payment_method', $paymentMethods[0]->value) === $method->value)>
                            {{ $method->label() }}
                        </label>
                    @endforeach
                </div>
                @error('payment_method')<p class="mt-1 text-sm text-mgv-danger">{{ $message }}</p>@enderror
            </fieldset>

            <x-admin.input label="Payment reference (optional)" name="payment_reference" placeholder="UPI or card slip number" />
            <x-admin.input label="Mobile (optional)" name="phone" type="tel" inputmode="tel" autocomplete="tel" data-counter-phone />
            <p class="-mt-3 mb-4 hidden text-sm text-mgv-muted" data-counter-customer-status></p>
            <x-admin.input label="Customer name (optional)" name="customer_name" placeholder="Walk-in customer" data-counter-name />
            <x-admin.input label="Email (optional)" name="email" type="email" autocomplete="email" data-counter-email />
            <x-admin.input label="Notes (optional)" name="notes" />

            <x-admin.button type="submit" class="w-full">Save sale</x-admin.button>
        </x-admin.card>
    </form>
@endsection
