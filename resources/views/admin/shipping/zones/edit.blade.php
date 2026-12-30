@extends('layouts.admin')
@section('title', 'Edit '.$zone->name)
@section('page_title', 'Edit shipping zone')
@section('content')
    <x-admin.page-header title="{{ $zone->name }}">
        <x-slot:actions>
            @can('shipping.manage')
                <form method="post" action="{{ route('admin.shipping.zones.destroy', $zone) }}" onsubmit="return confirm('Delete this zone?')">@csrf @method('DELETE')<x-admin.button variant="danger" type="submit">Delete</x-admin.button></form>
            @endcan
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.card class="mb-6" title="Zone">
        <form method="post" action="{{ route('admin.shipping.zones.update', $zone) }}" data-loading>
            @csrf @method('PUT')
            <x-admin.input label="Name" name="name" :value="old('name', $zone->name)" required />
            <div class="mb-4">
                <label class="admin-label" for="locations_text">Locations</label>
                <textarea id="locations_text" name="locations_text" rows="5" class="admin-input">{{ old('locations_text', $zone->locations->map(fn ($l) => $l->state_code ? $l->country_code.':'.$l->state_code : $l->country_code)->implode("\n")) }}</textarea>
            </div>
            <label class="mb-4 flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $zone->is_active))> Active</label>
            <x-admin.button type="submit">Save zone</x-admin.button>
        </form>
    </x-admin.card>

    <x-admin.card class="mb-6" title="Add shipping method">
        @can('shipping.manage')
            <form method="post" action="{{ route('admin.shipping.zones.methods.store', $zone) }}" class="space-y-3" data-loading>
                @csrf
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-admin.input label="Name" name="name" required />
                    <x-admin.input label="Code" name="code" placeholder="optional" />
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="admin-label" for="type">Type</label>
                        <select id="type" name="type" class="admin-input" required>
                            @foreach ($types as $type)
                                <option value="{{ $type->value }}">{{ $type->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <x-admin.input label="Flat amount" name="flat_amount" type="number" step="0.01" min="0" />
                </div>
                <div class="grid gap-4 sm:grid-cols-3">
                    <x-admin.input label="Min order amount" name="min_order_amount" type="number" step="0.01" min="0" />
                    <x-admin.input label="Free over amount" name="free_over_amount" type="number" step="0.01" min="0" />
                    <x-admin.input label="Weight rate / unit" name="weight_rate_per_unit" type="number" step="0.01" min="0" />
                </div>
                <div>
                    <label class="admin-label" for="weight_rates_text">Weight bands</label>
                    <textarea id="weight_rates_text" name="weight_rates_text" rows="3" class="admin-input" placeholder="0-5:8&#10;5-:15"></textarea>
                    <p class="mt-1 text-xs text-mgv-muted">Optional bands as min-max:amount</p>
                </div>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" checked> Active</label>
                <x-admin.button type="submit">Add method</x-admin.button>
            </form>
        @endcan
    </x-admin.card>

    <x-admin.card title="Methods" :padding="false">
        @if ($zone->methods->isEmpty())
            <x-admin.empty-state title="No methods yet" description="Add flat-rate, free, or weight-based methods for this zone." />
        @else
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead><tr><th>Name</th><th>Type</th><th>Amount</th><th>Min order</th><th></th></tr></thead>
                    <tbody class="divide-y divide-mgv-line">
                    @foreach ($zone->methods as $method)
                        <tr>
                            <td>{{ $method->name }} <div class="text-xs text-mgv-muted">{{ $method->code }}</div></td>
                            <td>{{ $method->type->label() }}</td>
                            <td><x-money :amount="$method->flat_amount ?? $method->weight_rate_per_unit ?? '0'" /></td>
                            <td>@if ($method->min_order_amount !== null)<x-money :amount="$method->min_order_amount" />@else—@endif</td>
                            <td class="text-right">
                                @can('shipping.manage')
                                    <form method="post" action="{{ route('admin.shipping.zones.methods.destroy', [$zone, $method]) }}" onsubmit="return confirm('Remove method?')">@csrf @method('DELETE')
                                        <x-admin.button variant="danger" type="submit">Remove</x-admin.button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-admin.card>
@endsection
