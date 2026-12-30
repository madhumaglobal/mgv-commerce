@extends('theme::layouts.storefront')

@section('content')
    <div class="sf-container">
        <div class="mb-8">
            @include('theme::partials.breadcrumbs', ['crumbs' => [['Categories', null]]])
            <h1 class="sf-page-title">Categories</h1>
            <p class="mt-2 text-sf-muted">Browse the catalog by category and subcategory.</p>
        </div>

        @if ($categories->isEmpty())
            <x-theme::empty-state title="No categories yet" description="No categories are available yet." />
        @else
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                @foreach ($categories as $category)
                    @include('theme::partials.category-tile', ['tile' => $category, 'detailed' => true])
                @endforeach
            </div>
        @endif
    </div>
@endsection
