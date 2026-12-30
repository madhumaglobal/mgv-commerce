@extends('layouts.admin')

@section('title', 'Create attribute')
@section('page_title', 'Create attribute')

@section('content')
    <x-admin.page-header title="Create attribute" />
    <x-admin.card>
        <form method="post" action="{{ route('admin.attributes.store') }}" data-loading>
            @csrf
            @include('admin.attributes.partials.form', ['types' => $types])
            <x-admin.button type="submit">Create attribute</x-admin.button>
            <x-admin.button variant="secondary" href="{{ route('admin.attributes.index') }}">Cancel</x-admin.button>
        </form>
    </x-admin.card>
@endsection
