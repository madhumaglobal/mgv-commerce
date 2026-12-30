@extends('layouts.admin')

@section('title', 'Create category')
@section('page_title', 'Create category')

@section('content')
    <x-admin.page-header title="Create category" description="Add a root or nested category." />

    <x-admin.card>
        <form method="post" action="{{ route('admin.categories.store') }}" enctype="multipart/form-data" data-loading>
            @csrf
            @include('admin.categories.partials.form', ['category' => null, 'parentOptions' => $parentOptions])
            <x-admin.button type="submit">Create category</x-admin.button>
            <x-admin.button variant="secondary" href="{{ route('admin.categories.index') }}">Cancel</x-admin.button>
        </form>
    </x-admin.card>
@endsection
