<x-admin.select :label="$label" :name="$name">
    @foreach ($options as $option => $text)
        <option value="{{ $option }}" @selected((string) $value === (string) $option)>{{ $text }}</option>
    @endforeach
</x-admin.select>
