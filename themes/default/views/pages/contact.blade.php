@extends('theme::layouts.storefront')

@section('content')
    <div class="sf-container">
        @include('theme::partials.breadcrumbs', ['crumbs' => [[$page->title ?? 'Contact', null]]])
        <div class="mb-10 max-w-2xl">
            <h1 class="sf-page-title">{{ $page->title ?? 'Contact' }}</h1>
            @if (! empty($page))
                <div class="sf-prose mt-3 text-sf-muted sm:text-lg">
                    {!! $page->safeBody() !!}
                </div>
            @endif
        </div>

        <div class="grid items-start gap-8 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.4fr)] lg:gap-12">
            <div class="flex flex-col gap-6">
                <ul class="flex flex-col gap-4">
                    @if ($store?->contactEmail)
                        <li class="sf-card flex items-start gap-4 p-5">
                            <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-sf-accent-soft text-sf-accent">@include('theme::partials.icon', ['icon' => 'mail'])</span>
                            <div class="min-w-0">
                                <div class="text-sm font-semibold">Email</div>
                                <a href="mailto:{{ $store->contactEmail }}" class="text-sm break-all text-sf-muted hover:text-sf-accent">{{ $store->contactEmail }}</a>
                            </div>
                        </li>
                    @endif
                    @if ($storePhoneHref)
                        <li class="sf-card flex items-start gap-4 p-5">
                            <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-sf-accent-soft text-sf-accent">@include('theme::partials.icon', ['icon' => 'phone'])</span>
                            <div>
                                <div class="text-sm font-semibold">Phone</div>
                                <a href="{{ $storePhoneHref }}" class="text-sm text-sf-muted hover:text-sf-accent">{{ $store->contactPhone }}</a>
                            </div>
                        </li>
                    @endif
                    @if ($storeAddress !== [])
                        <li class="sf-card flex items-start gap-4 p-5">
                            <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-sf-accent-soft text-sf-accent">@include('theme::partials.icon', ['icon' => 'pin'])</span>
                            <div>
                                <div class="text-sm font-semibold">Address</div>
                                <address class="text-sm text-sf-muted not-italic">
                                    @foreach ($storeAddress as $addressLine)<span class="block">{{ $addressLine }}</span>@endforeach
                                </address>
                            </div>
                        </li>
                    @endif
                </ul>
                @if ($socialLinks !== [])
                    <div>
                        <h2 class="mb-3 text-sm font-semibold">Follow us</h2>
                        @include('theme::partials.social-links')
                    </div>
                @endif
            </div>

            <div class="flex flex-col gap-4">
                @if (! empty($submitted))
                    <div class="sf-alert sf-alert-success" role="status">
                        Thanks{{ ! empty($submission['name']) ? ', '.$submission['name'] : '' }}. Your message was received for review.
                    </div>
                @endif

                <form method="post" action="{{ route('storefront.contact.submit') }}" class="sf-card flex flex-col gap-5 p-5 shadow-sm sm:p-8">
                    @csrf
                    <h2 class="text-lg font-semibold">Send us a message</h2>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label class="sf-label" for="name">Name</label>
                            <input id="name" name="name" type="text" autocomplete="name" value="{{ old('name') }}" required class="sf-input">
                            @error('name')<p class="sf-error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="sf-label" for="email">Email</label>
                            <input id="email" name="email" type="email" autocomplete="email" value="{{ old('email') }}" required class="sf-input">
                            @error('email')<p class="sf-error">{{ $message }}</p>@enderror
                        </div>
                    </div>
                    <div>
                        <label class="sf-label" for="message">Message</label>
                        <textarea id="message" name="message" rows="6" required class="sf-input">{{ old('message') }}</textarea>
                        @error('message')<p class="sf-error">{{ $message }}</p>@enderror
                    </div>
                    <x-theme::button type="submit" class="sm:self-start">Send message</x-theme::button>
                </form>
            </div>
        </div>
    </div>
@endsection
