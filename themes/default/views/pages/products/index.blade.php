@extends('theme::layouts.storefront')

@section('content')
    <div class="sf-container">
        <div class="mb-6 sm:mb-8">
            @include('theme::partials.breadcrumbs', ['crumbs' => [[$heading ?? 'Products', null]]])
            <h1 class="sf-page-title">{{ $heading ?? 'Products' }}</h1>
            @if (! empty($subheading))
                <p class="mt-2 max-w-2xl text-sf-muted">{{ $subheading }}</p>
            @endif
        </div>

        @include('theme::partials.listing', ['hideCategories' => $hideCategories ?? false, 'hideBrands' => $hideBrands ?? false])
    </div>
@endsection
