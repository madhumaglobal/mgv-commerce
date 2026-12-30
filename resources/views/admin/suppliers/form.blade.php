@extends('layouts.admin')
@section('title', $title)
@section('page_title', 'Suppliers')
@section('content')
    <x-admin.page-header title="{{ $title }}" />

    <x-admin.card>
        <form method="post" action="{{ $supplier->exists ? route('admin.suppliers.update', $supplier) : route('admin.suppliers.store') }}" data-loading>
            @csrf
            @if ($supplier->exists)
                @method('PUT')
            @endif
            <div class="grid gap-x-4 sm:grid-cols-2">
                <x-admin.input label="Name" name="name" :value="$supplier->name" required />
                <x-admin.input label="Mobile number" name="phone" type="tel" :value="$supplier->phone" />
                <x-admin.input label="Email" name="email" type="email" :value="$supplier->email" />
                <x-admin.input label="Tax or GST number" name="tax_number" :value="$supplier->tax_number" />
            </div>
            <x-admin.input label="Address" name="address" :value="$supplier->address" />
            <x-admin.input label="Notes" name="notes" :value="$supplier->notes" />
            <label class="mb-4 flex items-center gap-2 text-sm">
                <input type="checkbox" name="is_active" value="1" @checked($errors->any() ? old('is_active') : $supplier->is_active)>
                Active
            </label>
            <x-admin.button type="submit">Save supplier</x-admin.button>
            <x-admin.button variant="secondary" href="{{ route('admin.suppliers.index') }}">Back</x-admin.button>
        </form>
    </x-admin.card>
@endsection
