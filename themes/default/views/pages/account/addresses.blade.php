@extends('theme::layouts.account')

@section('account')
    <div>
        <h1 class="sf-page-title">Address book</h1>
        <p class="mt-2 text-sm text-sf-muted">Save billing and shipping addresses for faster checkout.</p>

        <div class="mt-8 grid gap-4 md:grid-cols-2">
            @forelse ($addresses as $address)
                <div class="sf-card space-y-3 p-5">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <p class="font-semibold">{{ $address->label ?: $address->name }}</p>
                            <p class="text-sm text-sf-muted">{{ $address->name }}</p>
                        </div>
                        <div class="flex flex-wrap gap-1">
                            @if ($address->is_default_billing)
                                <span class="rounded-full bg-sf-accent-soft px-2 py-0.5 text-xs text-sf-accent">Billing</span>
                            @endif
                            @if ($address->is_default_shipping)
                                <span class="rounded-full bg-sf-accent-soft px-2 py-0.5 text-xs text-sf-accent">Shipping</span>
                            @endif
                        </div>
                    </div>
                    <p class="text-sm">{{ $address->singleLine() }}</p>
                    @if ($address->phone)
                        <p class="text-sm text-sf-muted">{{ $address->phone }}</p>
                    @endif

                    <details class="rounded-sf border border-sf-line p-3">
                        <summary class="cursor-pointer text-sm font-semibold">Edit</summary>
                        <form method="post" action="{{ route('customer.addresses.update', $address) }}" class="mt-3 space-y-3">
                            @csrf
                            @method('PUT')
                            @include('theme::pages.account.partials.address-fields', ['address' => $address])
                            <x-theme::button type="submit" variant="secondary">Update address</x-theme::button>
                        </form>
                    </details>

                    <form method="post" action="{{ route('customer.addresses.destroy', $address) }}" onsubmit="return confirm('Remove this address?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-sm text-sf-danger hover:underline">Remove</button>
                    </form>
                </div>
            @empty
                <div class="sf-card p-8 text-center text-sf-muted md:col-span-2">No saved addresses yet.</div>
            @endforelse
        </div>

        <div class="sf-card mt-8 p-6">
            <h2 class="text-lg font-semibold">Add address</h2>
            <form method="post" action="{{ route('customer.addresses.store') }}" class="mt-4 grid gap-3 sm:grid-cols-2">
                @csrf
                @include('theme::pages.account.partials.address-fields', ['address' => null])
                <div class="sm:col-span-2">
                    <x-theme::button type="submit">Save address</x-theme::button>
                </div>
            </form>
        </div>
    </div>
@endsection
