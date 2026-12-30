@extends('layouts.admin')

@section('title', 'Create page')
@section('page_title', 'Create page')

@section('content')
    <x-admin.page-header title="Create page" description="Custom pages use SEO-friendly slugs under /pages/{slug}." />

    <x-admin.card>
        <form method="post" action="{{ route('admin.content.pages.store') }}" class="max-w-3xl">
            @csrf
            @include('admin.content.pages.partials.form')
            <div class="mt-6 flex gap-3">
                <x-admin.button type="submit">Create page</x-admin.button>
                <x-admin.button variant="secondary" href="{{ route('admin.content.pages.index') }}">Cancel</x-admin.button>
            </div>
        </form>
    </x-admin.card>
@endsection
