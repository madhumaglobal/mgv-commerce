@php
    /** @var \App\Modules\Customers\Models\CustomerAddress|null $address */
@endphp
<div>
    <label class="sf-label">Label</label>
    <input type="text" name="label" value="{{ old('label', $address->label ?? '') }}" class="sf-input" placeholder="Home, Work…">
</div>
<div>
    <label class="sf-label">Full name</label>
    <input type="text" name="name" value="{{ old('name', $address->name ?? '') }}" required class="sf-input">
</div>
<div>
    <label class="sf-label">Phone</label>
    <input type="text" name="phone" value="{{ old('phone', $address->phone ?? '') }}" class="sf-input">
</div>
<div>
    <label class="sf-label">Company</label>
    <input type="text" name="company" value="{{ old('company', $address->company ?? '') }}" class="sf-input">
</div>
<div class="sm:col-span-2">
    <label class="sf-label">Address line 1</label>
    <input type="text" name="line1" value="{{ old('line1', $address->line1 ?? '') }}" required class="sf-input">
</div>
<div class="sm:col-span-2">
    <label class="sf-label">Address line 2</label>
    <input type="text" name="line2" value="{{ old('line2', $address->line2 ?? '') }}" class="sf-input">
</div>
<div>
    <label class="sf-label">City</label>
    <input type="text" name="city" value="{{ old('city', $address->city ?? '') }}" required class="sf-input">
</div>
<div>
    <label class="sf-label">State / province</label>
    <input type="text" name="state" value="{{ old('state', $address->state ?? '') }}" class="sf-input">
</div>
<div>
    <label class="sf-label">Postal code</label>
    <input type="text" name="postal_code" value="{{ old('postal_code', $address->postal_code ?? '') }}" required class="sf-input">
</div>
<div>
    <label class="sf-label">Country (ISO)</label>
    <input type="text" name="country_code" value="{{ old('country_code', $address->country_code ?? ($store?->country ?? 'US')) }}" required maxlength="2" class="sf-input uppercase">
</div>
<label class="flex items-center gap-2 text-sm sm:col-span-2">
    <input type="checkbox" name="is_default_billing" value="1" @checked(old('is_default_billing', $address->is_default_billing ?? false))>
    Default billing address
</label>
<label class="flex items-center gap-2 text-sm sm:col-span-2">
    <input type="checkbox" name="is_default_shipping" value="1" @checked(old('is_default_shipping', $address->is_default_shipping ?? false))>
    Default shipping address
</label>
