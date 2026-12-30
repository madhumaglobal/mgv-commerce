@php $rate = $rate ?? null; @endphp
<div class="mb-4">
    <label class="admin-label" for="tax_class_id">Tax class</label>
    <select id="tax_class_id" name="tax_class_id" class="admin-input" required>
        @foreach ($classes as $class)
            <option value="{{ $class->id }}" @selected(old('tax_class_id', $rate->tax_class_id ?? '') === $class->id)>{{ $class->name }} ({{ $class->code }})</option>
        @endforeach
    </select>
</div>
<x-admin.input label="Name" name="name" :value="old('name', $rate->name ?? '')" required />
<div class="grid gap-4 sm:grid-cols-3">
    <x-admin.input label="Country code" name="country_code" :value="old('country_code', $rate->country_code ?? 'US')" required />
    <x-admin.input label="State code" name="state_code" :value="old('state_code', $rate->state_code ?? '')" placeholder="Optional" />
    <x-admin.input label="Rate %" name="rate" type="number" step="0.01" min="0" :value="old('rate', \App\Core\Support\Money::input($rate->rate ?? '0'))" required />
</div>
<x-admin.input label="Priority" name="priority" type="number" min="0" :value="old('priority', $rate->priority ?? 0)" />
<label class="mb-4 flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $rate->is_active ?? true))> Active</label>
