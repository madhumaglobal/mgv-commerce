<template data-line-template>
    <div class="@container py-3" data-line-row>
        <div class="flex flex-col gap-3 @xl:flex-row @xl:items-end">
            <input type="hidden" data-line-field="variant_id">
            <div class="min-w-0 @xl:flex-1 @xl:self-center">
                <div class="text-sm font-medium text-mgv-ink" data-line-text="name"></div>
                <div class="text-xs text-mgv-muted"><span data-line-text="sku"></span> · <span data-line-text="stock"></span></div>
            </div>
            <div class="flex flex-wrap items-end gap-3 @md:flex-nowrap">
                <label class="min-w-0 flex-1 text-xs text-mgv-muted @xl:w-24 @xl:flex-none">
                    <span class="block truncate" data-line-text="quantity_label">Quantity</span>
                    <input type="number" min="1" step="1" required class="admin-input" aria-label="Quantity" data-line-field="quantity">
                </label>
                <label class="min-w-0 flex-1 text-xs text-mgv-muted @xl:w-32 @xl:flex-none">
                    <span class="block truncate" data-line-text="price_label">Price each</span>
                    <input type="text" inputmode="decimal" pattern="\d{1,12}(\.\d{1,2})?" title="A price such as 120 or 120.50" required class="admin-input" aria-label="Price per unit" data-line-field="unit_price">
                </label>
                <div class="flex w-full items-center justify-end gap-3 @md:w-auto">
                    <div class="min-w-24 text-right text-sm font-semibold tabular-nums" data-line-text="total"></div>
                    <button type="button" class="admin-btn-ghost" aria-label="Remove item" data-line-remove>✕</button>
                </div>
            </div>
        </div>
    </div>
</template>
