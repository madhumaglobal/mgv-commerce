@extends('theme::layouts.storefront')

@section('content')
    <div class="sf-container">
        <div class="mb-8">
            @include('theme::partials.breadcrumbs', ['crumbs' => [['Brands', null]]])
            <h1 class="sf-page-title">Brands</h1>
            <p class="mt-2 text-sf-muted">Shop products by brand.</p>
        </div>

        @if ($brands->isEmpty())
            <x-theme::empty-state title="No brands yet" description="No brands are available yet." />
        @else
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-4 xl:grid-cols-5">
                @foreach ($brands as $brand)
                    @include('theme::partials.brand-tile', ['tile' => $brand, 'detailed' => true])
                @endforeach
            </div>
        @endif
    </div>
@endsection
