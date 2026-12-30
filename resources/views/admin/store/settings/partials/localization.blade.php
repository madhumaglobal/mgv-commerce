<x-admin.card title="Localization" description="Currency, timezone, and date presentation.">
    <form method="post" action="{{ route('admin.store.settings.update', 'localization') }}" data-loading>
        @csrf @method('PUT')
        <div class="grid gap-4 sm:grid-cols-2">
            <x-admin.select label="Currency" name="currency" required data-fills="currency_symbol">
                <option value="">Select a currency</option>
                @foreach (config('mgv_currencies') as $code => $currency)
                    <option value="{{ $code }}" data-fill-value="{{ $currency['symbol'] }}" @selected(old('currency', $data['currency']) === $code)>{{ $code }} — {{ $currency['name'] }} ({{ $currency['symbol'] }})</option>
                @endforeach
            </x-admin.select>
            <x-admin.input label="Currency symbol" name="currency_symbol" :value="old('currency_symbol', $data['currency_symbol'])" required />
        </div>
        <x-admin.select label="Timezone" name="timezone" required>
            <option value="">Select a timezone</option>
            @foreach ($timezones as $timezone => $timezoneLabel)
                <option value="{{ $timezone }}" data-search="{{ preg_replace('/([+-])0/', '$1', $timezoneLabel) }}" @selected(old('timezone', $data['timezone']) === $timezone)>{{ $timezoneLabel }}</option>
            @endforeach
        </x-admin.select>
        <div class="mb-4">
            <label class="admin-label" for="date_format">Date format</label>
            <select id="date_format" name="date_format" class="admin-input">
                @foreach (['Y-m-d','d/m/Y','m/d/Y','d-m-Y','M j, Y'] as $format)
                    <option value="{{ $format }}" @selected(old('date_format', $data['date_format']) === $format)>{{ $format }} ({{ now()->format($format) }})</option>
                @endforeach
            </select>
            @error('date_format')<p class="mt-1 text-sm text-mgv-danger">{{ $message }}</p>@enderror
        </div>
        <x-admin.input label="Locale" name="locale" :value="old('locale', $data['locale'])" required />
        <x-admin.button type="submit">Save localization</x-admin.button>
    </form>
</x-admin.card>