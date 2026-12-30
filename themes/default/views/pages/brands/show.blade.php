@extends('theme::layouts.storefront')

@section('content')
    <div class="sf-container">
        @include('theme::partials.breadcrumbs', ['crumbs' => [['Brands', route('storefront.brands.index')], [$brand->name, null]]])
        @include('theme::partials.collection-header', ['title' => $brand->name, 'summary' => $brand->description, 'image' => $brand->imageUrl()])
        @include('theme::partials.listing', ['hideCategories' => false, 'hideBrands' => true])
    </div>
@endsection
