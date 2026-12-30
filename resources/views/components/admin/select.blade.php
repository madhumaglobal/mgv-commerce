@props([
    'label' => null,
    'name',
])

<div class="mb-4">
    @if ($label)
        <label class="admin-label" for="{{ $name }}">{{ $label }}</label>
    @endif

    <select
        id="{{ $name }}"
        name="{{ $name }}"
        {{ $attributes->merge(['class' => 'admin-input'.($errors->has($name) ? ' border-red-400 focus:border-red-500 focus:ring-red-200' : '')]) }}
    >
        {{ $slot }}
    </select>

    @error($name)
        <p class="mt-1 text-sm text-mgv-danger">{{ $message }}</p>
    @enderror
</div>
