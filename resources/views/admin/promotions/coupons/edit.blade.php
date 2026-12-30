@extends('layouts.admin')

@section('title', 'Edit '.$coupon->code)
@section('page_title', 'Edit coupon')

@section('content')
    <x-admin.page-header title="{{ $coupon->code }}" description="{{ $coupon->name }}">
        <x-slot:actions>
            @can('promotions.manage')
                <form method="post" action="{{ route('admin.promotions.coupons.destroy', $coupon) }}" onsubmit="return confirm('Delete this coupon?')">
                    @csrf
                    @method('DELETE')
                    <x-admin.button variant="danger" type="submit">Delete</x-admin.button>
                </form>
            @endcan
        </x-slot:actions>
    </x-admin.page-header>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-admin.stat-card label="Times used" :value="(string) $report['times_used']" />
        <x-admin.stat-card label="Redeemed" :value="(string) $report['redeemed']" />
        <x-admin.stat-card label="Released (refunds)" :value="(string) $report['released']" />
        <x-admin.stat-card label="Total discount" :value="\App\Core\Support\Money::format($report['total_discount'])" />
    </div>

    <x-admin.card class="mb-6">
        <form method="post" action="{{ route('admin.promotions.coupons.update', $coupon) }}" data-loading>
            @csrf
            @method('PUT')
            @include('admin.promotions.coupons.partials.form', ['coupon' => $coupon])
            <div class="mt-6 flex gap-3">
                @can('promotions.manage')
                    <x-admin.button type="submit">Save changes</x-admin.button>
                @endcan
                <x-admin.button variant="secondary" href="{{ route('admin.promotions.coupons.index') }}">Back</x-admin.button>
            </div>
        </form>
    </x-admin.card>

    <x-admin.card title="Usage history" :padding="false">
        @if ($usages->isEmpty())
            <x-admin.empty-state title="No redemptions yet" description="Usage appears here when coupons are redeemed at order placement." />
        @else
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                    <tr>
                        <th>When</th>
                        <th>Customer</th>
                        <th>Order</th>
                        <th>Discount</th>
                        <th>Status</th>
                    </tr>
                    </thead>
                    <tbody class="divide-y divide-mgv-line">
                    @foreach ($usages as $usage)
                        <tr>
                            <td>{{ optional($usage->redeemed_at)->toDayDateTimeString() ?? '—' }}</td>
                            <td>{{ $usage->customer?->email ?? 'Guest' }}</td>
                            <td>{{ $usage->order_id ?? '—' }}</td>
                            <td>
                                <x-money :amount="$usage->discount_amount" />
                                @if ($usage->free_shipping)
                                    <span class="text-xs text-mgv-muted">+ free shipping</span>
                                @endif
                            </td>
                            <td>
                                <x-admin.badge :tone="$usage->status->value === 'redeemed' ? 'success' : 'neutral'">
                                    {{ $usage->status->label() }}
                                </x-admin.badge>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-mgv-line px-5 py-4">{{ $usages->links() }}</div>
        @endif
    </x-admin.card>
@endsection
