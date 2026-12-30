@php $unit = $unit ?? null; @endphp

<div class="grid gap-4 lg:grid-cols-2">
    <x-admin.input label="Name" name="name" :value="old('name', $unit?->displayName() ?? '')" required />
    <x-admin.input label="Shown as" name="symbol" :value="old('symbol', $unit?->displaySymbol() ?? '')" required help="Appears next to quantities and prices, for example Kg or Quintal." />
</div>

<div class="grid gap-4 lg:grid-cols-2">
    <x-admin.input label="Kilograms per unit" name="kg_factor" :value="old('kg_factor', $unit->kg_factor ?? '')" required help="Used when a weight quantity is converted for shipping. 1 Quintal is 100 Kg." />
    <x-admin.input label="Sort order" name="sort_order" type="number" :value="old('sort_order', $unit->sort_order ?? 50)" min="0" />
</div>

<label class="mb-4 flex items-center gap-2 text-sm">
    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $unit->is_active ?? true))>
    Active
</label>
