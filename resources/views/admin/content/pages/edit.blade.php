@extends('layouts.admin')

@section('title', $page->title)
@section('page_title', $page->title)

@section('content')
    <x-admin.page-header :title="$page->title" description="{{ $page->is_system ? 'System page' : 'Custom page' }} · /pages/{{ $page->slug }}">
        <x-slot:actions>
            @if ($page->is_published)
                <x-admin.button variant="secondary" href="{{ route('storefront.pages.show', $page->slug) }}" target="_blank">View</x-admin.button>
            @endif
            @can('content.manage')
                @unless ($page->is_system)
                    <form method="post" action="{{ route('admin.content.pages.destroy', $page) }}" onsubmit="return confirm('Delete this page?')">
                        @csrf
                        @method('DELETE')
                        <x-admin.button type="submit" variant="danger">Delete</x-admin.button>
                    </form>
                @endunless
            @endcan
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.card>
        <form method="post" action="{{ route('admin.content.pages.update', $page) }}" class="max-w-3xl">
            @csrf
            @method('PUT')
            @include('admin.content.pages.partials.form', ['page' => $page])
            <div class="mt-6 flex gap-3">
                <x-admin.button type="submit">Save page</x-admin.button>
                <x-admin.button variant="secondary" href="{{ route('admin.content.pages.index') }}">Back</x-admin.button>
            </div>
        </form>
    </x-admin.card>
@endsection
