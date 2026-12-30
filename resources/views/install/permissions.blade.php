@extends('install.layout')

@section('content')
    <h2>Directory permissions</h2>
    <p class="lead">The web server must be able to write logs, cache, sessions, and the <code>.env</code> file during installation.</p>

    @include('install.partials.checks-table', ['report' => $report])

    <form method="post" action="{{ route('install.permissions.pass') }}">
        @csrf
        <div class="actions">
            <a class="btn btn-secondary" href="{{ route('install.extensions') }}">Back</a>
            <button type="submit" class="btn btn-primary" @disabled(! $report['passed'])>Continue</button>
        </div>
    </form>
@endsection
