@extends('layouts.admin')
@section('title', 'Edit tax rate')
@section('page_title', 'Edit tax rate')
@section('content')
    <x-admin.page-header title="{{ $rate->name }}">
        <x-slot:actions>
            @can('tax.manage')
                <form method="post" action="{{ route('admin.tax.rates.destroy', $rate) }}" onsubmit="return confirm('Delete this rate?')">@csrf @method('DELETE')<x-admin.button variant="danger" type="submit">Delete</x-admin.button></form>
            @endcan
        </x-slot:actions>
    </x-admin.page-header>
    <x-admin.card>
        <form method="post" action="{{ route('admin.tax.rates.update', $rate) }}" data-loading>
            @csrf @method('PUT')
            @include('admin.tax.rates.partials.form', ['rate' => $rate])
            <div class="mt-4 flex gap-3"><x-admin.button type="submit">Save</x-admin.button><x-admin.button variant="secondary" href="{{ route('admin.tax.rates.index') }}">Back</x-admin.button></div>
        </form>
    </x-admin.card>
@endsection
