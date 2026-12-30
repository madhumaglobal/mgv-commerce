@extends('theme::layouts.storefront')

@section('content')
    @php
        $crumbs = [['Categories', route('storefront.categories.index')]];
        if ($category->parent?->is_active) {
            $crumbs[] = [$category->parent->name, route('storefront.categories.show', $category->parent->slug)];
        }
        $crumbs[] = [$category->name, null];
    @endphp
    <div class="sf-container">
        @include('theme::partials.breadcrumbs', ['crumbs' => $crumbs])
        @include('theme::partials.collection-header', ['title' => $category->name, 'summary' => $category->description, 'image' => $category->imageUrl()])

        @if ($category->children->isNotEmpty())
            <div class="mb-6 flex flex-wrap gap-2">
                @foreach ($category->children as $child)
                    <a href="{{ route('storefront.categories.show', $child->slug) }}" class="sf-chip px-4 py-2 font-medium">{{ $child->name }}</a>
                @endforeach
            </div>
        @endif

        @include('theme::partials.listing', ['hideCategories' => true, 'hideBrands' => false])
    </div>
@endsection
