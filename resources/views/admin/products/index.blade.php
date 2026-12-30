@extends('layouts.admin')

@section('title', 'Products')
@section('page_title', 'Products')

@section('content')
    <x-admin.page-header title="Products" description="Simple and variable products. Variants are independent purchasable SKUs.">
        <x-slot:actions>
            @can('products.manage')
                <x-admin.button href="{{ route('admin.products.create') }}">Add product</x-admin.button>
            @endcan
            <x-admin.button variant="secondary" href="{{ route('admin.products.export', request()->query()) }}">Export CSV</x-admin.button>
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.card class="mb-6" title="Search & filters">
        <form method="get" class="grid gap-3 lg:grid-cols-6">
            <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Search name, SKU, barcode" class="admin-input lg:col-span-2">
            <select name="status" class="admin-input">
                <option value="">All statuses</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected($filters['status'] === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
            <select name="type" class="admin-input">
                <option value="">All types</option>
                @foreach ($types as $type)
                    <option value="{{ $type->value }}" @selected($filters['type'] === $type->value)>{{ $type->label() }}</option>
                @endforeach
            </select>
            <select name="brand_id" class="admin-input">
                <option value="">All brands</option>
                @foreach ($brands as $brand)
                    <option value="{{ $brand->id }}" @selected($filters['brand_id'] === $brand->id)>{{ $brand->name }}</option>
                @endforeach
            </select>
            <select name="category_id" class="admin-input">
                <option value="">All categories</option>
                @foreach ($categories as $category)
                    <option value="{{ $category['id'] }}" @selected($filters['category_id'] === $category['id'])>{{ $category['label'] }}</option>
                @endforeach
            </select>
            <div class="flex gap-2 lg:col-span-6">
                <x-admin.button type="submit">Filter</x-admin.button>
                <x-admin.button variant="secondary" href="{{ route('admin.products.index') }}">Reset</x-admin.button>
            </div>
        </form>
    </x-admin.card>

    @can('products.manage')
        <x-admin.card class="mb-6" title="Import CSV">
            <form method="post" action="{{ route('admin.products.import') }}" enctype="multipart/form-data" class="flex flex-col gap-3 sm:flex-row sm:items-end" data-loading>
                @csrf
                <input type="file" name="csv" accept=".csv,text/csv" class="admin-input" required>
                <x-admin.button type="submit">Import</x-admin.button>
            </form>
            @error('csv')<p class="mt-2 text-sm text-mgv-danger">{{ $message }}</p>@enderror
        </x-admin.card>
    @endcan

    <form method="post" action="{{ route('admin.products.bulk') }}" data-loading>
        @csrf
        <x-admin.card title="Catalog" :padding="false">
            @if ($products->isEmpty())
                <x-admin.empty-state title="No products" description="Create a simple product or variable product with generated variants." />
            @else
                @can('products.manage')
                    <div class="flex flex-wrap items-center gap-2 border-b border-mgv-line px-5 py-3">
                        <select name="action" class="admin-input w-48" required>
                            <option value="">Bulk action</option>
                            <option value="publish">Publish</option>
                            <option value="draft">Move to draft</option>
                            <option value="archive">Archive</option>
                            <option value="feature">Feature</option>
                            <option value="unfeature">Unfeature</option>
                            <option value="delete">Delete / archive</option>
                        </select>
                        <x-admin.button type="submit" variant="secondary">Apply</x-admin.button>
                    </div>
                @endcan
                <div class="admin-table-wrap">
                    <table class="admin-table">
                        <thead>
                        <tr>
                            @can('products.manage')<th></th>@endcan
                            <th>Product</th>
                            <th>Type</th>
                            <th>Sold by</th>
                            <th>Status</th>
                            <th>Price</th>
                            <th></th>
                        </tr>
                        </thead>
                        <tbody class="divide-y divide-mgv-line">
                        @foreach ($products as $product)
                            <tr>
                                @can('products.manage')
                                    <td><input type="checkbox" name="ids[]" value="{{ $product->id }}"></td>
                                @endcan
                                <td>
                                    <div class="font-medium">{{ $product->name }}</div>
                                    <div class="text-xs text-mgv-muted">{{ $product->sku }} @if($product->is_featured) · Featured @endif</div>
                                </td>
                                <td>{{ $product->type->label() }}</td>
                                <td>{{ $product->sold_by?->label() ?? 'Pieces' }}</td>
                                <td>
                                    <x-admin.badge :tone="$product->status === \App\Modules\Catalog\Enums\ProductStatus::Published ? 'success' : 'neutral'">
                                        {{ $product->status->label() }}
                                    </x-admin.badge>
                                </td>
                                <td>
                                    <x-money :amount="$product->defaultVariant?->shopPrice() ?? $product->displayPrice()" />@if ($product->soldByWeight()) <span class="text-xs text-mgv-muted">/ {{ $product->quantityUnit() }}</span>@endif
                                    @if (! $product->soldByWeight() && $product->defaultVariant?->online_price !== null && config('mgv.store.online_pricing', true))
                                        <div class="text-xs text-mgv-muted">Online <x-money :amount="$product->defaultVariant->online_price" /></div>
                                    @endif
                                </td>
                                <td class="text-right space-x-2">
                                    <x-admin.button variant="secondary" href="{{ route('admin.products.edit', $product) }}">Edit</x-admin.button>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-mgv-line px-5 py-4">{{ $products->links() }}</div>
            @endif
        </x-admin.card>
    </form>
@endsection
