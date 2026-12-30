@extends('layouts.admin')
@section('title', 'Coupon usage')
@section('page_title', 'Coupon usage')
@section('content')
    <x-admin.page-header title="Coupon usage" description="Redeemed coupons on non-cancelled orders in the selected range." />
    @include('admin.reports.partials.nav', ['section' => 'coupons', 'period' => $period])
    @include('admin.reports.partials.filters', ['period' => $period, 'export' => 'coupons'])

    <x-admin.card :padding="false">
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead><tr><th>Code</th><th>Times used</th><th>Discount</th><th>Gross sales</th></tr></thead>
                <tbody class="divide-y divide-mgv-line">
                @forelse ($coupons as $row)
                    <tr>
                        <td class="font-medium">{{ $row->coupon_code }}</td>
                        <td>{{ $row->times_used }}</td>
                        <td><x-money :amount="$row->total_discount" /></td>
                        <td><x-money :amount="$row->gross_sales" /></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-5 py-4 text-mgv-muted">No coupon usage in this range.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </x-admin.card>
@endsection
