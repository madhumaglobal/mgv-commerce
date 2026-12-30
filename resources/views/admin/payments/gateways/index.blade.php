@extends('layouts.admin')
@section('title', 'Payment gateways')
@section('page_title', 'Payment gateways')
@section('content')
    <x-admin.page-header title="Payment gateways" description="Provider-independent extensions. Enable gateways, choose test or live mode, and store credentials securely." />

    <x-admin.card :padding="false">
        @if ($gateways === [])
            <x-admin.empty-state title="No gateways registered" description="Register a PaymentGatewayInterface implementation through the payment extension registry." />
        @else
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Gateway</th>
                            <th>Status</th>
                            <th>Mode</th>
                            <th>Currencies</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-mgv-line">
                        @foreach ($gateways as $gateway)
                            <tr>
                                <td>
                                    <div class="font-medium">{{ $gateway['name'] }}</div>
                                    <div class="text-xs text-mgv-muted">{{ $gateway['identifier'] }}</div>
                                </td>
                                <td>
                                    <x-admin.badge :tone="$gateway['is_enabled'] && $gateway['status'] === 'available' ? 'success' : 'neutral'">
                                        {{ $gateway['is_enabled'] ? $gateway['status_label'] : 'Disabled' }}
                                    </x-admin.badge>
                                </td>
                                <td class="capitalize">{{ $gateway['mode'] }}</td>
                                <td>{{ implode(', ', $gateway['supported_currencies']) }}</td>
                                <td class="text-right">
                                    <x-admin.button variant="secondary" href="{{ route('admin.payments.gateways.edit', $gateway['identifier']) }}">Configure</x-admin.button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-admin.card>
@endsection
