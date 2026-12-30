@extends('layouts.admin')

@section('title', 'Edit unit')
@section('page_title', 'Edit unit')

@section('content')
    <x-admin.page-header title="{{ $unit->displayName() }}">
        <x-slot:actions>
            @can('products.manage')
                @unless ($unit->is_system)
                    <form method="post" action="{{ route('admin.weight-units.destroy', $unit) }}" onsubmit="return confirm('Delete this unit?')">
                        @csrf @method('DELETE')
                        <x-admin.button variant="danger" type="submit">Delete</x-admin.button>
                    </form>
                @endunless
            @endcan
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.card>
        <form method="post" action="{{ route('admin.weight-units.update', $unit) }}" data-loading>
            @csrf @method('PUT')
            @include('admin.weight-units.partials.form', ['unit' => $unit])
            @can('products.manage')
                <x-admin.button type="submit">Save unit</x-admin.button>
            @endcan
            <x-admin.button variant="secondary" href="{{ route('admin.weight-units.index') }}">Back</x-admin.button>
        </form>
    </x-admin.card>
@endsection
