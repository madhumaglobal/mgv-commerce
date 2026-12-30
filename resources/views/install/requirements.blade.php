@extends('install.layout')

@section('content')
    <h2>Server requirements</h2>
    <p class="lead">MGV Commerce requires PHP 8.3+ and core language features available on typical shared hosting.</p>

    @include('install.partials.checks-table', ['report' => $report])

    <form method="post" action="{{ route('install.requirements.pass') }}">
        @csrf
        <div class="actions">
            <a class="btn btn-secondary" href="{{ route('install.welcome') }}">Back</a>
            <button type="submit" class="btn btn-primary" @disabled(! $report['passed'])>Continue</button>
        </div>
    </form>
@endsection
