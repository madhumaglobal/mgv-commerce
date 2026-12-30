@props([
    'label' => null,
    'name',
    'type' => 'text',
    'value' => null,
])

<div class="mb-4">
    @if ($label)
        <label class="admin-label" for="{{ $name }}">{{ $label }}</label>
    @endif

    <input
        id="{{ $name }}"
        name="{{ $name }}"
        type="{{ $type }}"
        value="{{ old($name, $value) }}"
        {{ $attributes->merge([
            'class' => 'admin-input'.($errors->has($name) ? ' border-red-400 focus:border-red-500 focus:ring-red-200' : ''),
        ]) }}
    >

    @error($name)
        <p class="mt-1 text-sm text-mgv-danger">{{ $message }}</p>
    @enderror
</div>
