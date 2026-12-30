@extends('layouts.admin')

@section('title', 'Edit category')
@section('page_title', 'Edit category')

@section('content')
    <x-admin.page-header title="{{ $category->name }}" description="Update taxonomy, SEO, and category attributes.">
        <x-slot:actions>
            @can('categories.manage')
                <form method="post" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm('Delete this category? Children move to its parent.')">
                    @csrf
                    @method('DELETE')
                    <x-admin.button variant="danger" type="submit">Delete</x-admin.button>
                </form>
            @endcan
        </x-slot:actions>
    </x-admin.page-header>

    <form method="post" action="{{ route('admin.categories.update', $category) }}" enctype="multipart/form-data" data-loading class="space-y-6">
        @csrf
        @method('PUT')

        <x-admin.card title="Category details">
            @include('admin.categories.partials.form', ['category' => $category, 'parentOptions' => $parentOptions])
        </x-admin.card>

        <x-admin.card title="Category attributes" description="Configure which attributes apply when products are assigned to this category.">
            @if ($attributes->isEmpty())
                <p class="text-sm text-mgv-muted">No attributes defined yet. Create attributes in Catalog first.</p>
            @else
                <div class="admin-table-wrap">
                    <table class="admin-table">
                        <thead>
                        <tr>
                            <th></th>
                            <th>Attribute</th>
                            <th>Type</th>
                            <th>Required</th>
                            <th>Filterable</th>
                            <th>Sort</th>
                        </tr>
                        </thead>
                        <tbody class="divide-y divide-mgv-line">
                        @foreach ($attributes as $attribute)
                            @php
                                $pivot = $category->attributes->firstWhere('id', $attribute->id)?->pivot;
                                $checked = in_array($attribute->id, old('attribute_ids', $selectedAttributeIds), true);
                            @endphp
                            <tr>
                                <td>
                                    <input type="checkbox" name="attribute_ids[]" value="{{ $attribute->id }}" @checked($checked)>
                                </td>
                                <td class="font-medium">{{ $attribute->name }}</td>
                                <td>{{ $attribute->type->label() }}</td>
                                <td>
                                    <input type="checkbox" name="attribute_config[{{ $attribute->id }}][is_required]" value="1"
                                           @checked(old('attribute_config.'.$attribute->id.'.is_required', $pivot->is_required ?? false))>
                                </td>
                                <td>
                                    <input type="checkbox" name="attribute_config[{{ $attribute->id }}][is_filterable]" value="1"
                                           @checked(old('attribute_config.'.$attribute->id.'.is_filterable', $pivot->is_filterable ?? true))>
                                </td>
                                <td>
                                    <input type="number" name="attribute_config[{{ $attribute->id }}][sort_order]" min="0"
                                           value="{{ old('attribute_config.'.$attribute->id.'.sort_order', $pivot->sort_order ?? 0) }}"
                                           class="admin-input w-20">
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-admin.card>

        @can('categories.manage')
            <x-admin.button type="submit">Save category</x-admin.button>
        @endcan
        <x-admin.button variant="secondary" href="{{ route('admin.categories.index') }}">Back</x-admin.button>
    </form>
@endsection
