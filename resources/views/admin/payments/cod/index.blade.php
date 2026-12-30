@extends('layouts.admin')
@section('title', 'COD collections')
@section('page_title', 'COD collections')
@section('content')
    <x-admin.page-header title="COD collections" description="Track cash-on-delivery collection and settlement.">
        <x-slot:actions>
            <x-admin.button variant="secondary" href="{{ route('admin.payments.cod.settlements') }}">Settlements</x-admin.button>
            <x-admin.button variant="secondary" href="{{ route('admin.payments.gateways.edit', 'cod') }}">COD settings</x-admin.button>
        </x-slot:actions>
    </x-admin.page-header>

    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            {{ $errors->first() }}
        </div>
    @endif

    <x-admin.card>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-mgv-line text-left text-mgv-muted">
                        <th class="px-3 py-2 font-medium">Order</th>
                        <th class="px-3 py-2 font-medium">Amount</th>
                        <th class="px-3 py-2 font-medium">Payment</th>
                        <th class="px-3 py-2 font-medium">COD status</th>
                        <th class="px-3 py-2 font-medium">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($payments as $payment)
                        <tr class="border-b border-mgv-line/70">
                            <td class="px-3 py-3">
                                <div class="font-medium">{{ $payment->order?->number ?? '—' }}</div>
                                <div class="text-xs text-mgv-muted">{{ $payment->transaction_reference }}</div>
                            </td>
                            <td class="px-3 py-3">{{ $payment->currency }} <x-money :amount="$payment->amount" /></td>
                            <td class="px-3 py-3">{{ $payment->status->label() }}</td>
                            <td class="px-3 py-3">{{ $payment->meta['cod_status'] ?? '—' }}</td>
                            <td class="px-3 py-3">
                                <div class="flex flex-wrap gap-2">
                                    @if ($payment->status->value === 'pending')
                                        <form method="post" action="{{ route('admin.payments.cod.collect', $payment) }}">
                                            @csrf
                                            <x-admin.button type="submit">Mark collected</x-admin.button>
                                        </form>
                                    @elseif (($payment->meta['cod_status'] ?? null) === 'collected')
                                        <form method="post" action="{{ route('admin.payments.cod.settle', $payment) }}">
                                            @csrf
                                            <x-admin.button type="submit" variant="secondary">Record settlement</x-admin.button>
                                        </form>
                                    @else
                                        <span class="text-xs text-mgv-muted">Settled</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-3 py-6 text-center text-mgv-muted">No COD payments yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $payments->links() }}</div>
    </x-admin.card>
@endsection
