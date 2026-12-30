@extends('install.layout')

@section('content')
    <h2>PHP extension verification</h2>
    <p class="lead">These extensions are required by Laravel and MGV Commerce. At least one database PDO driver must be available.</p>

    @include('install.partials.checks-table', ['report' => $report])

    <form method="post" action="{{ route('install.extensions.pass') }}">
        @csrf
        <div class="actions">
            <a class="btn btn-secondary" href="{{ route('install.requirements') }}">Back</a>
            <button type="submit" class="btn btn-primary" @disabled(! $report['passed'])>Continue</button>
        </div>
    </form>
@endsection
