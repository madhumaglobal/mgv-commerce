@extends('layouts.admin')

@section('title', $banner->name)
@section('page_title', $banner->name)

@section('content')
    <x-admin.page-header :title="$banner->name">
        <x-slot:actions>
            @can('content.manage')
                <form method="post" action="{{ route('admin.content.banners.destroy', $banner) }}" onsubmit="return confirm('Delete this banner?')">
                    @csrf
                    @method('DELETE')
                    <x-admin.button type="submit" variant="danger">Delete</x-admin.button>
                </form>
            @endcan
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.card>
        <form method="post" action="{{ route('admin.content.banners.update', $banner) }}" enctype="multipart/form-data" class="max-w-3xl">
            @csrf
            @method('PUT')
            @include('admin.content.banners.partials.form', ['banner' => $banner])
            <div class="mt-6 flex gap-3">
                <x-admin.button type="submit">Save banner</x-admin.button>
                <x-admin.button variant="secondary" href="{{ route('admin.content.banners.index') }}">Back</x-admin.button>
            </div>
        </form>
    </x-admin.card>
@endsection
