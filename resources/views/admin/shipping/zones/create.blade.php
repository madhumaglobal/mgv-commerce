@extends('layouts.admin')
@section('title', 'Create shipping zone')
@section('page_title', 'Create shipping zone')
@section('content')
    <x-admin.card>
        <form method="post" action="{{ route('admin.shipping.zones.store') }}" data-loading>
            @csrf
            <x-admin.input label="Name" name="name" :value="old('name')" required />
            <div class="mb-4">
                <label class="admin-label" for="locations_text">Locations</label>
                <textarea id="locations_text" name="locations_text" rows="5" class="admin-input" placeholder="One per line: US or US:CA">{{ old('locations_text') }}</textarea>
                <p class="mt-1 text-xs text-mgv-muted">Use ISO country codes. Optional state as COUNTRY:STATE.</p>
            </div>
            <label class="mb-4 flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', true))> Active</label>
            <div class="flex gap-3"><x-admin.button type="submit">Create</x-admin.button><x-admin.button variant="secondary" href="{{ route('admin.shipping.zones.index') }}">Cancel</x-admin.button></div>
        </form>
    </x-admin.card>
@endsection
