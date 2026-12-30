@php
    $coupon = $coupon ?? null;
    $selectedProducts = old('product_ids', $coupon?->products->pluck('id')->all() ?? []);
    $selectedCategories = old('category_ids', $coupon?->categories->pluck('id')->all() ?? []);
    $selectedCustomers = old('customer_ids', $coupon?->customers->pluck('id')->all() ?? []);
@endphp

<div class="grid gap-4 sm:grid-cols-2">
    <x-admin.input label="Code" name="code" :value="old('code', $coupon->code ?? '')" required />
    <x-admin.input label="Name" name="name" :value="old('name', $coupon->name ?? '')" required />
</div>

<div class="mb-4">
    <label class="admin-label" for="description">Description</label>
    <textarea id="description" name="description" rows="3" class="admin-input">{{ old('description', $coupon->description ?? '') }}</textarea>
</div>

<div class="grid gap-4 sm:grid-cols-2">
    <div class="mb-4">
        <label class="admin-label" for="type">Type</label>
        <select id="type" name="type" class="admin-input" required>
            @foreach ($types as $type)
                <option value="{{ $type->value }}" @selected(old('type', $coupon->type->value ?? 'percentage') === $type->value)>
                    {{ $type->label() }}
                </option>
            @endforeach
        </select>
    </div>
    <x-admin.input label="Value" name="value" type="number" step="0.01" min="0" :value="old('value', \App\Core\Support\Money::input($coupon->value ?? '10'))" />
</div>
<p class="mb-4 -mt-2 text-xs text-mgv-muted">Percent or fixed amount. Ignored for free shipping.</p>

<div class="grid gap-4 sm:grid-cols-2">
    <x-admin.input label="Minimum cart amount" name="min_subtotal" type="number" step="0.01" min="0" :value="old('min_subtotal', \App\Core\Support\Money::input($coupon->min_subtotal ?? ''))" />
    <x-admin.input label="Maximum discount" name="max_discount" type="number" step="0.01" min="0" :value="old('max_discount', \App\Core\Support\Money::input($coupon->max_discount ?? ''))" />
</div>

<div class="grid gap-4 sm:grid-cols-2">
    <x-admin.input label="Total usage limit" name="usage_limit" type="number" min="1" :value="old('usage_limit', $coupon->usage_limit ?? '')" />
    <x-admin.input label="Per-customer usage limit" name="usage_per_customer" type="number" min="1" :value="old('usage_per_customer', $coupon->usage_per_customer ?? '')" />
</div>
<p class="mb-4 -mt-2 text-xs text-mgv-muted">Leave usage limits blank for unlimited redemptions.</p>

<div class="grid gap-4 sm:grid-cols-2">
    <x-admin.input label="Starts at" name="starts_at" type="datetime-local" :value="old('starts_at', optional($coupon?->starts_at)->format('Y-m-d\\TH:i'))" />
    <x-admin.input label="Expires at" name="ends_at" type="datetime-local" :value="old('ends_at', optional($coupon?->ends_at)->format('Y-m-d\\TH:i'))" />
</div>

<div class="mb-4 flex flex-wrap gap-6">
    <label class="flex items-center gap-2 text-sm">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $coupon->is_active ?? true))>
        Active
    </label>
    <label class="flex items-center gap-2 text-sm">
        <input type="checkbox" name="allows_stacking" value="1" @checked(old('allows_stacking', $coupon->allows_stacking ?? false))>
        Allow stacking with other coupons
    </label>
</div>

<h3 class="mb-3 mt-6 text-sm font-semibold text-mgv-ink">Restrictions</h3>
<p class="mb-4 text-sm text-mgv-muted">Leave a restriction empty to allow all. When set, the coupon only applies to matching cart lines / customers.</p>

<div class="mb-4">
    <label class="admin-label" for="product_ids">Products</label>
    <select id="product_ids" name="product_ids[]" class="admin-input" multiple size="6">
        @foreach ($products as $product)
            <option value="{{ $product->id }}" @selected(in_array($product->id, $selectedProducts, true))>{{ $product->name }}</option>
        @endforeach
    </select>
</div>

<div class="mb-4">
    <label class="admin-label" for="category_ids">Categories</label>
    <select id="category_ids" name="category_ids[]" class="admin-input" multiple size="6">
        @foreach ($categories as $category)
            <option value="{{ $category->id }}" @selected(in_array($category->id, $selectedCategories, true))>{{ $category->name }}</option>
        @endforeach
    </select>
</div>

<div class="mb-4">
    <label class="admin-label" for="customer_ids">Customers</label>
    <select id="customer_ids" name="customer_ids[]" class="admin-input" multiple size="6">
        @foreach ($customers as $customer)
            <option value="{{ $customer->id }}" @selected(in_array((string) $customer->id, array_map('strval', $selectedCustomers), true))>
                {{ $customer->name }} ({{ $customer->email ?: ($customer->phone ?: 'No email') }})
            </option>
        @endforeach
    </select>
</div>
