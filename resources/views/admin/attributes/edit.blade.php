@extends('layouts.admin')

@section('title', 'Edit attribute')
@section('page_title', 'Edit attribute')

@section('content')
    <x-admin.page-header title="{{ $attribute->name }}" description="Type: {{ $attribute->type->label() }} · code {{ $attribute->code }}">
        <x-slot:actions>
            @can('catalog.manage')
                <form method="post" action="{{ route('admin.attributes.destroy', $attribute) }}" onsubmit="return confirm('Delete this attribute and its values?')">
                    @csrf @method('DELETE')
                    <x-admin.button variant="danger" type="submit">Delete</x-admin.button>
                </form>
            @endcan
        </x-slot:actions>
    </x-admin.page-header>

    <div class="space-y-6">
        <x-admin.card title="Attribute details">
            <form method="post" action="{{ route('admin.attributes.update', $attribute) }}" data-loading>
                @csrf @method('PUT')
                @include('admin.attributes.partials.form', ['attribute' => $attribute, 'types' => $types])
                @can('catalog.manage')
                    <x-admin.button type="submit">Save attribute</x-admin.button>
                @endcan
            </form>
        </x-admin.card>

        @if ($attribute->type->usesPredefinedValues())
            <x-admin.card title="Attribute values" description="Predefined options for select/color attributes.">
                @can('catalog.manage')
                    <form method="post" action="{{ route('admin.attributes.values.store', $attribute) }}" class="mb-6 grid gap-3 sm:grid-cols-[1fr_1fr_100px_auto] items-end" data-loading>
                        @csrf
                        <x-admin.input label="Label" name="label" value="" required />
                        <x-admin.input label="Value" name="value" value="" placeholder="Auto from label if empty" />
                        <x-admin.input label="Sort" name="sort_order" type="number" value="0" min="0" />
                        <x-admin.button type="submit">Add value</x-admin.button>
                    </form>
                @endcan

                @if ($attribute->values->isEmpty())
                    <p class="text-sm text-mgv-muted">No values yet.</p>
                @else
                    <div class="admin-table-wrap">
                        <table class="admin-table">
                            <thead>
                            <tr>
                                <th>Label</th>
                                <th>Value</th>
                                <th>Sort</th>
                                <th>Status</th>
                                <th></th>
                            </tr>
                            </thead>
                            <tbody class="divide-y divide-mgv-line">
                            @foreach ($attribute->values as $value)
                                <tr>
                                    <td colspan="5">
                                        <form method="post" action="{{ route('admin.attributes.values.update', [$attribute, $value]) }}" class="grid gap-3 sm:grid-cols-[1fr_1fr_80px_auto_auto] items-center" data-loading>
                                            @csrf @method('PUT')
                                            <input name="label" value="{{ old('label', $value->label) }}" class="admin-input" required>
                                            <input name="value" value="{{ old('value', $value->value) }}" class="admin-input" required>
                                            <input type="number" name="sort_order" value="{{ old('sort_order', $value->sort_order) }}" class="admin-input" min="0">
                                            <label class="flex items-center gap-2 text-sm whitespace-nowrap">
                                                <input type="checkbox" name="is_active" value="1" @checked($value->is_active)> Active
                                            </label>
                                            <div class="flex gap-2 justify-end">
                                                @can('catalog.manage')
                                                    <x-admin.button type="submit" variant="secondary">Save</x-admin.button>
                                                @endcan
                                            </div>
                                        </form>
                                        @can('catalog.manage')
                                            <form method="post" action="{{ route('admin.attributes.values.destroy', [$attribute, $value]) }}" class="mt-2 text-right" onsubmit="return confirm('Delete this value?')">
                                                @csrf @method('DELETE')
                                                <x-admin.button variant="danger" type="submit">Delete</x-admin.button>
                                            </form>
                                        @endcan
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-admin.card>
        @endif
    </div>
@endsection
