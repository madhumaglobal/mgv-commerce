@php $attribute = $attribute ?? null; @endphp

<x-admin.input label="Name" name="name" :value="old('name', $attribute->name ?? '')" required />
<div class="grid gap-4 sm:grid-cols-2">
    <x-admin.input label="Slug" name="slug" :value="old('slug', $attribute->slug ?? '')" placeholder="Auto-generated if empty" />
    <x-admin.input label="Code" name="code" :value="old('code', $attribute->code ?? '')" placeholder="Machine key, e.g. color" />
</div>

<x-admin.select label="Type" name="type">
    @foreach ($types as $type)
        <option value="{{ $type->value }}" @selected(old('type', $attribute?->type->value ?? 'text') === $type->value)>
            {{ $type->label() }}
        </option>
    @endforeach
</x-admin.select>

<div class="mb-4">
    <label class="admin-label" for="description">Description</label>
    <textarea id="description" name="description" rows="3" class="admin-input">{{ old('description', $attribute->description ?? '') }}</textarea>
</div>

<div class="grid gap-4 sm:grid-cols-3">
    <x-admin.input label="Sort order" name="sort_order" type="number" :value="old('sort_order', $attribute->sort_order ?? 0)" min="0" />
    <label class="mb-4 flex items-center gap-2 self-end text-sm">
        <input type="checkbox" name="is_filterable" value="1" @checked(old('is_filterable', $attribute->is_filterable ?? true))>
        Filterable
    </label>
    <label class="mb-4 flex items-center gap-2 self-end text-sm">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $attribute->is_active ?? true))>
        Active
    </label>
</div>
