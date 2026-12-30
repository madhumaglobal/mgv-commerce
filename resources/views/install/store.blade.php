@extends('install.layout')

@section('content')
    <h2>Initial store configuration</h2>
    <p class="lead">These values become your default store identity. You can change them later from the admin area.</p>

    <form method="post" action="{{ route('install.store.save') }}">
        @csrf
        <div class="field">
            <label for="name">Store name</label>
            <input type="text" id="name" name="name" value="{{ old('name', $store['name'] ?? '') }}" required>
        </div>
        <div class="field">
            <label for="email">Store email</label>
            <input type="email" id="email" name="email" value="{{ old('email', $store['email'] ?? '') }}" required>
        </div>
        <div class="row">
            <div class="field">
                <label for="currency">Currency (ISO)</label>
                <input type="text" id="currency" name="currency" maxlength="3" value="{{ old('currency', $store['currency'] ?? 'USD') }}" required>
            </div>
            <div class="field">
                <label for="country">Country (ISO)</label>
                <input type="text" id="country" name="country" maxlength="2" value="{{ old('country', $store['country'] ?? 'US') }}" required>
            </div>
        </div>
        <div class="row">
            <div class="field">
                <label for="locale">Locale</label>
                <input type="text" id="locale" name="locale" value="{{ old('locale', $store['locale'] ?? 'en') }}" required>
            </div>
            <div class="field">
                <label for="timezone">Timezone</label>
                <input type="text" id="timezone" name="timezone" value="{{ old('timezone', $store['timezone'] ?? 'UTC') }}" required>
            </div>
        </div>

        <div class="actions">
            <a class="btn btn-secondary" href="{{ route('install.migrate') }}">Back</a>
            <button type="submit" class="btn btn-primary">Save store settings</button>
        </div>
    </form>
@endsection
