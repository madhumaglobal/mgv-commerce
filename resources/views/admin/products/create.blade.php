@extends('layouts.admin')

@section('title', 'Create product')
@section('page_title', 'Create product')

@section('content')
    <x-admin.page-header title="Create product" description="Simple products get one default purchasable variant. Variable products can generate variants later." />

    <x-admin.card>
        <form method="post" action="{{ route('admin.products.store') }}" enctype="multipart/form-data" data-loading>
            @csrf
            @include('admin.products.partials.form')
            <x-admin.button type="submit">Create product</x-admin.button>
            <x-admin.button variant="secondary" href="{{ route('admin.products.index') }}">Cancel</x-admin.button>
        </form>
    </x-admin.card>
@endsection
