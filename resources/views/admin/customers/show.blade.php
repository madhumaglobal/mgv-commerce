@extends('layouts.admin')

@section('title', 'Customer · '.$customer->name)
@section('page_title', $customer->name)

@section('content')
    <x-admin.page-header :title="$customer->name" :description="$customer->email ?: ($customer->phone ?: 'No email')">
        <x-slot:actions>
            <x-admin.button variant="secondary" href="{{ route('admin.customers.index') }}">Back</x-admin.button>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="mb-6 grid gap-4 lg:grid-cols-3">
        <x-admin.card>
            <p class="text-xs uppercase tracking-wide text-mgv-muted">Orders</p>
            <p class="mt-1 text-2xl font-semibold">{{ $customer->orders_count }}</p>
        </x-admin.card>
        <x-admin.card>
            <p class="text-xs uppercase tracking-wide text-mgv-muted">Status</p>
            <p class="mt-2"><x-admin.badge :tone="$customer->is_active ? 'success' : 'neutral'">{{ $customer->is_active ? 'Active' : 'Inactive' }}</x-admin.badge></p>
        </x-admin.card>
        <x-admin.card>
            <p class="text-xs uppercase tracking-wide text-mgv-muted">Last login</p>
            <p class="mt-1 text-sm">{{ $customer->last_login_at?->toDayDateTimeString() ?? 'Never' }}</p>
        </x-admin.card>
    </div>

    @can('customers.manage')
        <x-admin.card title="Account details" class="mb-6">
            <form method="post" action="{{ route('admin.customers.update', $customer) }}" class="space-y-4" data-loading>
                @csrf @method('PUT')
                <x-admin.input label="Name" name="name" :value="old('name', $customer->name)" required />
                <x-admin.input label="Email" name="email" type="email" :value="old('email', $customer->email)" />
                <x-admin.input label="Phone" name="phone" :value="old('phone', $customer->phone)" />
                <x-admin.input label="New password" name="password" type="password" help="Leave blank to keep the current password." />
                <x-admin.input label="Confirm password" name="password_confirmation" type="password" />
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $customer->is_active))> Active</label>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="mark_verified" value="1" @checked(old('mark_verified', (bool) $customer->email_verified_at))> Email verified</label>
                <div>
                    <label class="mb-1 block text-sm font-medium">Groups</label>
                    <div class="space-y-2">
                        @foreach ($groups as $group)
                            <label class="flex items-center gap-2 text-sm">
                                <input type="checkbox" name="group_ids[]" value="{{ $group->id }}" @checked(collect(old('group_ids', $customer->groups->pluck('id')))->contains($group->id))>
                                {{ $group->name }}
                            </label>
                        @endforeach
                    </div>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium" for="notes">Internal notes</label>
                    <textarea id="notes" name="notes" rows="3" class="admin-input">{{ old('notes', $customer->notes) }}</textarea>
                    <p class="mt-1 text-xs text-mgv-muted">Notes are never shown on the storefront or public APIs.</p>
                </div>
                <x-admin.button type="submit">Save customer</x-admin.button>
            </form>
        </x-admin.card>

        <x-admin.card title="Privacy" class="mb-6">
            <p class="mb-4 text-sm text-mgv-muted">Anonymize personal data, remove addresses, and soft-delete the account. Order history is retained without PII linkage beyond the anonymized record.</p>
            <form method="post" action="{{ route('admin.customers.destroy', $customer) }}" onsubmit="return confirm('Anonymize and deactivate this customer?');">
                @csrf @method('DELETE')
                <x-admin.button type="submit" variant="danger">Anonymize customer</x-admin.button>
            </form>
        </x-admin.card>
    @endcan

    <div class="grid gap-6 lg:grid-cols-2">
        <x-admin.card title="Addresses" :padding="false">
            @if ($customer->addresses->isEmpty())
                <x-admin.empty-state title="No addresses" description="The customer has not saved an address book yet." />
            @else
                <ul class="divide-y divide-mgv-line">
                    @foreach ($customer->addresses as $address)
                        <li class="px-5 py-4 text-sm">
                            <p class="font-medium">{{ $address->label ?: $address->name }}</p>
                            <p class="text-mgv-muted">{{ $address->singleLine() }}</p>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-admin.card>

        <x-admin.card title="Recent orders" :padding="false">
            @if ($recentOrders->isEmpty())
                <x-admin.empty-state title="No orders" description="Orders linked to this customer appear here." />
            @else
                <div class="admin-table-wrap">
                    <table class="admin-table">
                        <thead><tr><th>Order</th><th>Status</th><th>Total</th></tr></thead>
                        <tbody class="divide-y divide-mgv-line">
                        @foreach ($recentOrders as $order)
                            <tr>
                                <td><a class="text-mgv-accent hover:underline" href="{{ route('admin.orders.show', $order) }}">{{ $order->number }}</a></td>
                                <td>{{ $order->status->label() }}</td>
                                <td><x-money :amount="$order->grand_total" /></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-admin.card>
    </div>
@endsection
