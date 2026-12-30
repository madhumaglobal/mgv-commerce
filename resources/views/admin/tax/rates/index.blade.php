@extends('layouts.admin')
@section('title', 'Tax rates')
@section('page_title', 'Tax rates')
@section('content')
    <x-admin.page-header title="Tax rates" description="Country and optional state rates. Configure only the jurisdictions you sell into.">
        <x-slot:actions>
            @can('tax.manage')
                <x-admin.button href="{{ route('admin.tax.rates.create') }}">Add rate</x-admin.button>
            @endcan
            <x-admin.button variant="secondary" href="{{ route('admin.tax.classes.index') }}">Tax classes</x-admin.button>
        </x-slot:actions>
    </x-admin.page-header>
    <x-admin.card class="mb-6" title="Filter">
        <form method="get" class="flex flex-col gap-3 sm:flex-row">
            <input type="search" name="q" value="{{ $filters['q'] }}" class="admin-input" placeholder="Search">
            <select name="tax_class_id" class="admin-input">
                <option value="">All classes</option>
                @foreach ($classes as $class)
                    <option value="{{ $class->id }}" @selected($filters['tax_class_id'] === $class->id)>{{ $class->name }}</option>
                @endforeach
            </select>
            <x-admin.button type="submit">Filter</x-admin.button>
        </form>
    </x-admin.card>
    <x-admin.card :padding="false">
        @if ($rates->isEmpty())
            <x-admin.empty-state title="No tax rates" description="Add administrator-controlled rates. No GST or other national rates are hard-coded." />
        @else
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead><tr><th>Name</th><th>Class</th><th>Region</th><th>Rate %</th><th></th></tr></thead>
                    <tbody class="divide-y divide-mgv-line">
                    @foreach ($rates as $rate)
                        <tr>
                            <td>{{ $rate->name }}</td>
                            <td>{{ $rate->taxClass?->name }}</td>
                            <td>{{ $rate->country_code }}{{ $rate->state_code ? '-'.$rate->state_code : '' }}</td>
                            <td><x-money :amount="$rate->rate" /></td>
                            <td class="text-right"><x-admin.button variant="secondary" href="{{ route('admin.tax.rates.edit', $rate) }}">Edit</x-admin.button></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-mgv-line px-5 py-4">{{ $rates->links() }}</div>
        @endif
    </x-admin.card>
@endsection
