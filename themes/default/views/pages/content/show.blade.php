@extends('theme::layouts.storefront')

@section('content')
    <article class="sf-container max-w-3xl">
        @include('theme::partials.breadcrumbs', ['crumbs' => [[$page->title, null]]])
        <header class="mb-8 border-b border-sf-line pb-6">
            <h1 class="sf-page-title text-balance sm:text-4xl">{{ $page->title }}</h1>
            @if ($page->updated_at)
                <p class="mt-3 text-sm text-sf-muted">Last updated {{ $page->updated_at->toFormattedDateString() }}</p>
            @endif
        </header>
        <div class="sf-prose text-base leading-7">
            {!! $page->safeBody() !!}
        </div>
    </article>
@endsection
