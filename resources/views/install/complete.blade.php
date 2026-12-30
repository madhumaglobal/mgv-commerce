@extends('install.layout')

@section('content')
    <h2>Installation complete</h2>
    <p class="lead">
        Everything required for a first boot is configured. Finishing will write a secure installation lock and
        disable the installer routes for unauthenticated visitors.
    </p>

    <div class="alert alert-ok">
        After you finish, visit the storefront home page. Keep a backup of your <code>.env</code> file offline.
        Never commit it to version control.
    </div>

    <form method="post" action="{{ route('install.complete.finish') }}">
        @csrf
        <div class="actions">
            <a class="btn btn-secondary" href="{{ route('install.application') }}">Back</a>
            <button type="submit" class="btn btn-primary">Finish installation</button>
        </div>
    </form>
@endsection
