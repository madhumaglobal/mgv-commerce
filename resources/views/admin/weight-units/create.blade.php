@extends('layouts.admin')

@section('title', 'Create unit')
@section('page_title', 'Create unit')

@section('content')
    <x-admin.page-header title="Create unit" />
    <x-admin.card>
        <form method="post" action="{{ route('admin.weight-units.store') }}" data-loading>
            @csrf
            @include('admin.weight-units.partials.form')
            <x-admin.button type="submit">Create unit</x-admin.button>
            <x-admin.button variant="secondary" href="{{ route('admin.weight-units.index') }}">Cancel</x-admin.button>
        </form>
    </x-admin.card>
@endsection
