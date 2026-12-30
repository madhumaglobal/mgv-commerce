@extends('layouts.admin')
@section('title', 'Create tax rate')
@section('page_title', 'Create tax rate')
@section('content')
    <x-admin.card>
        <form method="post" action="{{ route('admin.tax.rates.store') }}" data-loading>
            @csrf
            @include('admin.tax.rates.partials.form')
            <div class="mt-4 flex gap-3"><x-admin.button type="submit">Create</x-admin.button><x-admin.button variant="secondary" href="{{ route('admin.tax.rates.index') }}">Cancel</x-admin.button></div>
        </form>
    </x-admin.card>
@endsection
