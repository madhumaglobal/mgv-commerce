@extends('install.layout')

@section('content')
    <h2>Database migrations</h2>
    <p class="lead">Create the application schema. This runs <code>php artisan migrate --force</code> on the server and does not expose SQL credentials to the browser.</p>

    <div class="alert alert-warn">
        Use an empty database when possible. Re-running migrations on a partially configured database may fail; check the logs if that happens.
    </div>

    <form method="post" action="{{ route('install.migrate.run') }}">
        @csrf
        <div class="actions">
            <a class="btn btn-secondary" href="{{ route('install.database-test') }}">Back</a>
            <button type="submit" class="btn btn-primary">Run migrations</button>
        </div>
    </form>
@endsection
