@php
    $gridClass = match ($appearance['grid_columns']) {
        '3' => 'lg:grid-cols-3',
        '5' => $gridSidebar ?? false ? 'xl:grid-cols-5' : 'lg:grid-cols-4 xl:grid-cols-5',
        default => $gridSidebar ?? false ? 'xl:grid-cols-4' : 'lg:grid-cols-4',
    };
@endphp
<div class="sf-product-grid {{ $gridClass }}">
    @foreach ($products as $product)
        @include('theme::partials.product-card', ['product' => $product])
    @endforeach
</div>
