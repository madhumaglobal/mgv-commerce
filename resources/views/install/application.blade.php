@extends('install.layout')

@section('content')
    <h2>Application configuration</h2>
    <p class="lead">Finalize public URL and environment defaults. Debug mode should stay off on production hosting.</p>

    <form method="post" action="{{ route('install.application.save') }}">
        @csrf
        <div class="field">
            <label for="app_name">Application name</label>
            <input type="text" id="app_name" name="app_name" value="{{ old('app_name', $application['app_name'] ?? 'MGV Commerce') }}">
        </div>
        <div class="field">
            <label for="app_url">Application URL</label>
            <input type="url" id="app_url" name="app_url" value="{{ old('app_url', $application['app_url'] ?? url('/')) }}" required>
        </div>
        <label class="check">
            <input type="hidden" name="debug" value="0">
            <input type="checkbox" name="debug" value="1" @checked(old('debug', $application['debug'] ?? false))>
            <span>Enable debug mode (not recommended for live stores)</span>
        </label>

        <div class="actions">
            <a class="btn btn-secondary" href="{{ route('install.admin') }}">Back</a>
            <button type="submit" class="btn btn-primary">Save application settings</button>
        </div>
    </form>
@endsection
