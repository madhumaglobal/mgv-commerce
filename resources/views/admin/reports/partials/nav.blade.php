<nav class="mb-6 flex flex-wrap gap-2 text-sm">
    @php
        $links = [
            'index' => ['Reports', route('admin.reports.index')],
            'sales' => ['Sales', route('admin.reports.sales')],
            'orders' => ['Orders', route('admin.reports.orders')],
            'products' => ['Products', route('admin.reports.products')],
            'customers' => ['Customers', route('admin.reports.customers')],
            'coupons' => ['Coupons', route('admin.reports.coupons')],
            'payments' => ['Payments', route('admin.reports.payments')],
        ];
        $active = $section ?? 'index';
    @endphp
    @foreach ($links as $key => [$label, $url])
        <a href="{{ $url }}?from={{ urlencode($period['from'] ?? '') }}&to={{ urlencode($period['to'] ?? '') }}&granularity={{ urlencode($period['granularity'] ?? 'day') }}"
           class="rounded-full px-4 py-2 {{ $active === $key ? 'bg-mgv-ink text-white' : 'border border-mgv-line hover:border-mgv-accent' }}">
            {{ $label }}
        </a>
    @endforeach
</nav>
