@extends('layouts.admin')
@section('title', $gateway->name())
@section('page_title', $gateway->name())
@section('content')
    <x-admin.page-header :title="$gateway->name()" description="Identifier: {{ $gateway->identifier() }} · Runtime status: {{ $gateway->status()->label() }}">
        <x-slot:actions>
            <x-admin.button variant="secondary" href="{{ route('admin.payments.gateways.index') }}">Back</x-admin.button>
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.card title="Gateway settings">
        <form method="post" action="{{ route('admin.payments.gateways.update', $gateway->identifier()) }}" data-loading>
            @csrf @method('PUT')
            <label class="mb-4 flex items-center gap-2 text-sm">
                <input type="checkbox" name="is_enabled" value="1" @checked(old('is_enabled', $setting->is_enabled))>
                Enable this gateway
            </label>

            <x-admin.select label="Mode" name="mode" required>
                @foreach (\App\Modules\Payments\Enums\PaymentMode::cases() as $mode)
                    <option value="{{ $mode->value }}" @selected(old('mode', $setting->mode?->value) === $mode->value)>{{ $mode->label() }}</option>
                @endforeach
            </x-admin.select>

            @foreach ($schema->fields as $field)
                <x-admin.input
                    :label="$field->label"
                    :name="'credentials['.$field->key.']'"
                    :type="$field->secret ? 'password' : 'text'"
                    :value="old('credentials.'.$field->key, $credentials[$field->key] ?? '')"
                    :required="$field->required && ! $field->secret"
                    :help="$field->description"
                    :autocomplete="$field->secret ? 'new-password' : null"
                />
                @if ($field->secret)
                    <p class="mb-4 -mt-2 text-xs text-mgv-muted">Leave blank to keep the existing secret.</p>
                @endif
            @endforeach

            @if (count($schema->settingsFields) > 0)
                <h3 class="mb-3 mt-6 text-sm font-semibold text-mgv-ink">Operational settings</h3>
                @foreach ($schema->settingsFields as $field)
                    <x-admin.input
                        :label="$field->label"
                        :name="'settings['.$field->key.']'"
                        type="text"
                        :value="old('settings.'.$field->key, $gatewaySettings[$field->key] ?? '')"
                        :required="$field->required"
                        :help="$field->description"
                    />
                @endforeach
            @endif

            @can('payments.manage')
                <x-admin.button type="submit">Save gateway</x-admin.button>
            @endcan
        </form>
    </x-admin.card>
@endsection
