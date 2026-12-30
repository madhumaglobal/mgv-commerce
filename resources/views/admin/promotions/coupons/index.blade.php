@extends('layouts.admin')

@section('title', 'Promotions')
@section('page_title', 'Promotions')

@section('content')
    <x-admin.page-header title="Coupons" description="Manage discount and free-shipping coupons. Eligibility is always validated server-side.">
        <x-slot:actions>
            @can('promotions.manage')
                <x-admin.button href="{{ route('admin.promotions.coupons.create') }}">Add coupon</x-admin.button>
            @endcan
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.card class="mb-6" title="Search">
        <form method="get" class="flex flex-col gap-3 sm:flex-row">
            <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Search code or name" class="admin-input">
            <select name="status" class="admin-input sm:w-40">
                <option value="">All statuses</option>
                <option value="active" @selected($filters['status'] === 'active')>Active</option>
                <option value="inactive" @selected($filters['status'] === 'inactive')>Inactive</option>
            </select>
            <x-admin.button type="submit">Search</x-admin.button>
            <x-admin.button variant="secondary" href="{{ route('admin.promotions.coupons.index') }}">Reset</x-admin.button>
        </form>
    </x-admin.card>

    <x-admin.card title="Coupons" :padding="false">
        @if ($coupons->isEmpty())
            <x-admin.empty-state title="No coupons found" description="Create a coupon to offer discounts or free shipping at checkout." />
        @else
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                    <tr>
                        <th>Code</th>
                        <th>Type</th>
                        <th>Value</th>
                        <th>Usage</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody class="divide-y divide-mgv-line">
                    @foreach ($coupons as $coupon)
                        <tr>
                            <td>
                                <div class="font-medium">{{ $coupon->code }}</div>
                                <div class="text-xs text-mgv-muted">{{ $coupon->name }}</div>
                            </td>
                            <td>{{ $coupon->type->label() }}</td>
                            <td>
                                @if ($coupon->type === \App\Modules\Promotions\Enums\CouponType::FreeShipping)
                                    Free shipping
                                @elseif ($coupon->type === \App\Modules\Promotions\Enums\CouponType::Percentage)
                                    {{ rtrim(rtrim((string) $coupon->value, '0'), '.') }}%
                                @else
                                    <x-money :amount="$coupon->value" />
                                @endif
                            </td>
                            <td>
                                {{ $coupon->times_used }}
                                @if ($coupon->usage_limit)
                                    / {{ $coupon->usage_limit }}
                                @endif
                            </td>
                            <td>
                                <x-admin.badge :tone="$coupon->is_active ? 'success' : 'neutral'">
                                    {{ $coupon->is_active ? 'Active' : 'Inactive' }}
                                </x-admin.badge>
                            </td>
                            <td class="text-right">
                                <x-admin.button variant="secondary" href="{{ route('admin.promotions.coupons.edit', $coupon) }}">Edit</x-admin.button>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-mgv-line px-5 py-4">{{ $coupons->links() }}</div>
        @endif
    </x-admin.card>
@endsection
