@if ($products->isEmpty())
    <x-theme::empty-state title="No products found" description="{{ ($gridSidebar ?? true) ? 'No products match your filters.' : 'There are no products to show here right now.' }}" />
@else
    @include('theme::partials.product-list', ['products' => $products, 'gridSidebar' => $gridSidebar ?? true])
    @if ($products->hasPages())
        <div class="mt-10">{{ $products->onEachSide(1)->links('theme::partials.pagination') }}</div>
    @endif
@endif
