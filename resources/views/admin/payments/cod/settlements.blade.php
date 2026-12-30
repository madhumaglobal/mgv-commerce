@extends('layouts.admin')
@section('title', 'COD settlements')
@section('page_title', 'COD settlements')
@section('content')
    <x-admin.page-header title="COD settlements" description="Collection and settlement ledger for cash on delivery.">
        <x-slot:actions>
            <x-admin.button variant="secondary" href="{{ route('admin.payments.cod.index') }}">Back to COD</x-admin.button>
        </x-slot:actions>
    </x-admin.page-header>

    <p class="mb-4 text-sm text-mgv-muted">Pending COD collections: {{ $pendingCount }}</p>

    <x-admin.card>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-mgv-line text-left text-mgv-muted">
                        <th class="px-3 py-2 font-medium">When</th>
                        <th class="px-3 py-2 font-medium">Type</th>
                        <th class="px-3 py-2 font-medium">Order</th>
                        <th class="px-3 py-2 font-medium">Amount</th>
                        <th class="px-3 py-2 font-medium">Recorded by</th>
                        <th class="px-3 py-2 font-medium">Notes</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($settlements as $settlement)
                        <tr class="border-b border-mgv-line/70">
                            <td class="px-3 py-3">{{ $settlement->recorded_at?->toDayDateTimeString() }}</td>
                            <td class="px-3 py-3">{{ $settlement->type }}</td>
                            <td class="px-3 py-3">{{ $settlement->order?->number ?? '—' }}</td>
                            <td class="px-3 py-3">{{ $settlement->currency }} <x-money :amount="$settlement->amount" /></td>
                            <td class="px-3 py-3">{{ $settlement->recorder?->name ?? '—' }}</td>
                            <td class="px-3 py-3">{{ $settlement->notes ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-3 py-6 text-center text-mgv-muted">No COD settlements recorded.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $settlements->links() }}</div>
    </x-admin.card>
@endsection
