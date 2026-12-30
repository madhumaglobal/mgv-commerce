@extends('layouts.admin')

@section('title', 'Edit brand')
@section('page_title', 'Edit brand')

@section('content')
    <x-admin.page-header title="{{ $brand->name }}">
        <x-slot:actions>
            @can('brands.manage')
                <form method="post" action="{{ route('admin.brands.destroy', $brand) }}" onsubmit="return confirm('Delete this brand?')">
                    @csrf @method('DELETE')
                    <x-admin.button variant="danger" type="submit">Delete</x-admin.button>
                </form>
            @endcan
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.card>
        <form method="post" action="{{ route('admin.brands.update', $brand) }}" enctype="multipart/form-data" data-loading>
            @csrf @method('PUT')
            @include('admin.brands.partials.form', ['brand' => $brand])
            @can('brands.manage')
                <x-admin.button type="submit">Save brand</x-admin.button>
            @endcan
            <x-admin.button variant="secondary" href="{{ route('admin.brands.index') }}">Back</x-admin.button>
        </form>
    </x-admin.card>
@endsection
