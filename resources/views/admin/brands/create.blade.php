@extends('layouts.admin')

@section('title', 'Create brand')
@section('page_title', 'Create brand')

@section('content')
    <x-admin.page-header title="Create brand" />
    <x-admin.card>
        <form method="post" action="{{ route('admin.brands.store') }}" enctype="multipart/form-data" data-loading>
            @csrf
            @include('admin.brands.partials.form')
            <x-admin.button type="submit">Create brand</x-admin.button>
            <x-admin.button variant="secondary" href="{{ route('admin.brands.index') }}">Cancel</x-admin.button>
        </form>
    </x-admin.card>
@endsection
