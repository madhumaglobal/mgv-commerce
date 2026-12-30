@extends('layouts.admin')

@section('title', 'Create coupon')
@section('page_title', 'Create coupon')

@section('content')
    <x-admin.page-header title="Create coupon" description="Configure discount rules, limits, and restrictions." />

    <x-admin.card>
        <form method="post" action="{{ route('admin.promotions.coupons.store') }}" data-loading>
            @csrf
            @include('admin.promotions.coupons.partials.form')
            <div class="mt-6 flex gap-3">
                <x-admin.button type="submit">Create coupon</x-admin.button>
                <x-admin.button variant="secondary" href="{{ route('admin.promotions.coupons.index') }}">Cancel</x-admin.button>
            </div>
        </form>
    </x-admin.card>
@endsection
