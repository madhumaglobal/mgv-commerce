@extends('layouts.admin')

@section('title', 'Edit product')
@section('page_title', 'Edit product')

@section('content')
    <x-admin.page-header title="{{ $product->name }}" description="{{ $product->type->label() }} · {{ $product->status->label() }}">
        <x-slot:actions>
            @can('products.manage')
                <form method="post" action="{{ route('admin.products.duplicate', $product) }}">@csrf<x-admin.button type="submit" variant="secondary">Duplicate</x-admin.button></form>
                <form method="post" action="{{ route('admin.products.archive', $product) }}">@csrf<x-admin.button type="submit" variant="secondary">Archive</x-admin.button></form>
                <form method="post" action="{{ route('admin.products.destroy', $product) }}" onsubmit="return confirm('Delete this product? Products with order history are archived instead.')">
                    @csrf @method('DELETE')
                    <x-admin.button type="submit" variant="danger">Delete</x-admin.button>
                </form>
            @endcan
        </x-slot:actions>
    </x-admin.page-header>

    <form method="post" action="{{ route('admin.products.update', $product) }}" enctype="multipart/form-data" class="space-y-6" data-loading>
        @csrf @method('PUT')

        <x-admin.card title="Product details">
            @include('admin.products.partials.form', ['product' => $product, 'defaultVariant' => $product->defaultVariant])
        </x-admin.card>

        <x-admin.card title="Attributes">
            <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($attributes as $attribute)
                    <label class="flex items-center gap-2 text-sm">
                        <input type="checkbox" name="attribute_ids[]" value="{{ $attribute->id }}"
                               @checked(in_array($attribute->id, old('attribute_ids', $product->attributes->pluck('id')->all()), true))>
                        {{ $attribute->name }} ({{ $attribute->type->label() }})
                    </label>
                @endforeach
            </div>
            @if ($product->isVariable())
                <p class="mt-4 mb-2 text-sm font-medium">Used for variations</p>
                <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($attributes->where(fn ($a) => $a->type->usesPredefinedValues()) as $attribute)
                        <label class="flex items-center gap-2 text-sm">
                            <input type="checkbox" name="variation_attribute_ids[]" value="{{ $attribute->id }}"
                                   @checked(in_array($attribute->id, old('variation_attribute_ids', $product->attributes->where('pivot.used_for_variations', true)->pluck('id')->all()), true))>
                            {{ $attribute->name }}
                        </label>
                    @endforeach
                </div>
            @endif
        </x-admin.card>

        <x-admin.card title="Purchasable variants" description="Each variant is an independent SKU with its own price and stock reference.">
            @foreach ($product->variants as $index => $variant)
                <div class="mb-4 grid gap-3 rounded-lg border border-mgv-line p-4 lg:grid-cols-6">
                    <input type="hidden" name="variants[{{ $index }}][id]" value="{{ $variant->id }}">
                    <x-admin.input label="SKU" :name="'variants['.$index.'][sku]'" :value="old('variants.'.$index.'.sku', $variant->sku)" required />
                    <x-admin.input label="Name" :name="'variants['.$index.'][name]'" :value="old('variants.'.$index.'.name', $variant->name)" />
                    <div data-price-field data-piece-label="Regular" data-weight-label="Regular / {unit}">
                        <x-admin.input label="{{ $product->soldByWeight() ? 'Regular / '.$product->quantityUnit() : 'Regular' }}" :name="'variants['.$index.'][regular_price]'" :value="old('variants.'.$index.'.regular_price', \App\Core\Support\Money::input($variant->regular_price))" inputmode="decimal" required />
                    </div>
                    <div data-piece-price @class(['hidden' => $product->soldByWeight()])>
                        <x-admin.input label="Sale" :name="'variants['.$index.'][sale_price]'" :value="old('variants.'.$index.'.sale_price', \App\Core\Support\Money::input($variant->sale_price))" inputmode="decimal" />
                    </div>
                    @if (config('mgv.store.online_pricing', true))
                        <div data-piece-price @class(['hidden' => $product->soldByWeight()])>
                            <x-admin.input label="Online" :name="'variants['.$index.'][online_price]'" :value="old('variants.'.$index.'.online_price', \App\Core\Support\Money::input($variant->online_price))" inputmode="decimal" />
                        </div>
                    @endif
                    <div data-price-field data-piece-label="Cost" data-weight-label="Cost / {unit}">
                        <x-admin.input label="{{ $product->soldByWeight() ? 'Cost / '.$product->quantityUnit() : 'Cost' }}" :name="'variants['.$index.'][cost_price]'" :value="old('variants.'.$index.'.cost_price', \App\Core\Support\Money::input($variant->cost_price))" inputmode="decimal" />
                    </div>
                    <x-admin.input label="Stock ref" :name="'variants['.$index.'][stock_reference]'" :value="old('variants.'.$index.'.stock_reference', $variant->stock_reference)" />
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="variants[{{ $index }}][is_active]" value="1" @checked(old('variants.'.$index.'.is_active', $variant->is_active))> Active</label>
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="variants[{{ $index }}][is_default]" value="1" @checked(old('variants.'.$index.'.is_default', $variant->is_default))> Default</label>
                    @if ($variant->attributeValues->isNotEmpty())
                        <div class="lg:col-span-6 text-xs text-mgv-muted">
                            {{ $variant->attributeValues->pluck('label')->implode(' / ') }}
                        </div>
                    @endif
                </div>
            @endforeach
        </x-admin.card>

        @can('products.manage')
            <x-admin.button type="submit">Save product</x-admin.button>
        @endcan
        <x-admin.button variant="secondary" href="{{ route('admin.products.index') }}">Back</x-admin.button>
    </form>

    @if ($product->images->isNotEmpty())
        <x-admin.card class="mt-6" title="Gallery">
            <div class="grid gap-4 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($product->images as $image)
                    <div class="rounded-lg border border-mgv-line p-3">
                        <img src="{{ $image->url() }}" alt="{{ $image->alt }}" class="mb-2 h-28 w-full object-contain">
                        <div class="mb-2 text-xs">{{ $image->is_primary ? 'Primary' : 'Gallery' }}</div>
                        @can('products.manage')
                            <div class="flex flex-wrap gap-2">
                                @unless ($image->is_primary)
                                    <form method="post" action="{{ route('admin.products.images.primary', [$product, $image]) }}">@csrf
                                        <x-admin.button type="submit" variant="secondary">Make primary</x-admin.button>
                                    </form>
                                @endunless
                                <form method="post" action="{{ route('admin.products.images.destroy', [$product, $image]) }}" onsubmit="return confirm('Remove image?')">
                                    @csrf @method('DELETE')
                                    <x-admin.button type="submit" variant="danger">Remove</x-admin.button>
                                </form>
                            </div>
                        @endcan
                    </div>
                @endforeach
            </div>
        </x-admin.card>
    @endif

    @if ($product->isVariable())
        <x-admin.card class="mt-6" title="Generate variants" description="Cartesian combinations of selected attribute values. Existing combinations are skipped.">
            <form method="post" action="{{ route('admin.products.variants.generate', $product) }}" class="space-y-4" data-loading>
                @csrf
                @foreach ($attributes->where(fn ($a) => $a->type->usesPredefinedValues()) as $i => $attribute)
                    <div class="rounded-lg border border-mgv-line p-4">
                        <div class="mb-2 font-medium">{{ $attribute->name }}</div>
                        <input type="hidden" name="axes[{{ $i }}][attribute_id]" value="{{ $attribute->id }}">
                        <div class="grid gap-2 sm:grid-cols-3">
                            @foreach ($attribute->values as $value)
                                <label class="flex items-center gap-2 text-sm">
                                    <input type="checkbox" name="axes[{{ $i }}][attribute_value_ids][]" value="{{ $value->id }}">
                                    {{ $value->label }}
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endforeach
                <div class="grid gap-4 sm:grid-cols-4">
                    <x-admin.input label="Default regular price" name="regular_price" value="0.00" inputmode="decimal" required />
                    <x-admin.input label="Sale price" name="sale_price" value="" />
                    <x-admin.input label="Cost price" name="cost_price" value="" />
                    <x-admin.input label="Stock reference" name="stock_reference" value="" />
                </div>
                <x-admin.button type="submit">Generate variants</x-admin.button>
            </form>
        </x-admin.card>
    @endif
@endsection
