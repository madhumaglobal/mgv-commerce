@extends('layouts.admin')
@section('title', 'New purchase')
@section('page_title', 'New purchase')
@section('content')
    <x-admin.page-header title="New purchase" description="Record stock you have received. Quantities are added to inventory when you save." />

    <form
        method="post"
        action="{{ route('admin.purchases.store') }}"
        class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_320px]"
        data-line-items
        data-search-url="{{ route('admin.purchases.products') }}"
        data-supplier-lookup-url="{{ route('admin.purchases.supplier') }}"
        data-currency-symbol="{{ $store->currencySymbol }}"
        data-loading
    >
        @csrf
        <input type="hidden" name="entry_key" value="{{ $entryKey }}">
        <script type="application/json" data-line-initial>@json($lines)</script>

        <div class="flex min-w-0 flex-col gap-6">
            <x-admin.card title="Items">
                @include('admin.partials.line-search')

                <div class="divide-y divide-mgv-line" data-line-rows></div>
                <p class="py-8 text-center text-sm text-mgv-muted" data-line-empty>No items yet. Search or scan what you bought.</p>

                <template data-line-template>
                    <div class="flex flex-wrap items-end gap-x-4 gap-y-2 py-3" data-line-row>
                        <input type="hidden" data-line-field="variant_id">
                        <div class="min-w-0 flex-1 basis-48 self-center">
                            <div class="text-sm font-medium text-mgv-ink" data-line-text="name"></div>
                            <div class="text-xs text-mgv-muted"><span data-line-text="sku"></span> · <span data-line-text="stock"></span></div>
                        </div>
                        <label class="w-20 text-xs text-mgv-muted">Quantity
                            <input type="number" min="1" step="1" required class="admin-input" aria-label="Quantity" data-line-field="quantity">
                        </label>
                        <label class="w-28 text-xs text-mgv-muted">Unit cost
                            <input type="text" inputmode="decimal" pattern="\d{1,12}(\.\d{1,2})?" title="A price such as 120 or 120.50" required class="admin-input" aria-label="Unit cost" data-line-field="unit_cost">
                        </label>
                        <div class="w-24 self-center text-right text-sm font-semibold tabular-nums" data-line-text="total"></div>
                        <button type="button" class="admin-btn-ghost" aria-label="Remove item" data-line-remove>✕</button>
                    </div>
                </template>
            </x-admin.card>

            <x-admin.card title="Supplier (optional)" description="Enter the mobile number to load a saved supplier, or fill in the details of a new one.">
                <div class="grid gap-x-4 sm:grid-cols-2">
                    <div>
                        <x-admin.input label="Mobile number" name="supplier_phone" type="tel" inputmode="tel" autocomplete="off" maxlength="50" data-supplier-phone />
                        <p class="-mt-3 mb-4 hidden text-sm text-mgv-muted" role="status" data-supplier-status></p>
                    </div>
                    <x-admin.input label="Supplier name" name="supplier_name" maxlength="255" autocomplete="off" data-supplier-field="name" />
                    <x-admin.input label="Email" name="supplier_email" type="email" maxlength="255" autocomplete="off" data-supplier-field="email" />
                    <x-admin.input label="Tax or GST number" name="supplier_tax_number" maxlength="64" autocomplete="off" data-supplier-field="tax_number" />
                </div>
                <x-admin.input label="Address" name="supplier_address" maxlength="1000" autocomplete="off" data-supplier-field="address" />

                @if ($suppliersWithoutMobile->isNotEmpty())
                    <x-admin.select label="Or choose a saved supplier without a mobile number" name="supplier_id" data-supplier-saved>
                        <option value="">None</option>
                        @foreach ($suppliersWithoutMobile as $supplier)
                            <option value="{{ $supplier->id }}" @selected(old('supplier_id') === $supplier->id)>{{ $supplier->name }}</option>
                        @endforeach
                    </x-admin.select>
                @endif
            </x-admin.card>
        </div>

        <x-admin.card title="Details" class="h-fit">
            <x-admin.input label="Purchase date" name="purchased_on" type="date" :value="$today" max="{{ $today }}" required />
            <x-admin.input label="Bill number (optional)" name="reference" />
            <x-admin.input label="Notes (optional)" name="notes" />

            <label class="mb-4 flex items-start gap-2 text-sm">
                <input type="checkbox" name="update_cost" value="1" class="mt-1" @checked($errors->any() ? old('update_cost') : true)>
                <span>Update each product's cost price</span>
            </label>

            <div class="mb-4 flex justify-between border-t border-mgv-line pt-3 text-lg font-semibold tabular-nums"><span>Total</span><span data-total="grand_total"></span></div>

            <x-admin.button type="submit" class="w-full">Save purchase</x-admin.button>
        </x-admin.card>
    </form>
@endsection
