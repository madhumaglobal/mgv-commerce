@extends('layouts.admin')

@section('title', 'Create banner')
@section('page_title', 'Create banner')

@section('content')
    <x-admin.page-header title="Create banner" />

    <x-admin.card>
        <form method="post" action="{{ route('admin.content.banners.store') }}" enctype="multipart/form-data" class="max-w-3xl">
            @csrf
            @include('admin.content.banners.partials.form')
            <div class="mt-6 flex gap-3">
                <x-admin.button type="submit">Create banner</x-admin.button>
                <x-admin.button variant="secondary" href="{{ route('admin.content.banners.index') }}">Cancel</x-admin.button>
            </div>
        </form>
    </x-admin.card>
@endsection
