@extends('install.layout')

@section('content')
    <h2>Database connection test</h2>
    <p class="lead">We will verify connectivity using the settings from the previous step. The response never includes usernames or passwords.</p>

    <table>
        <tbody>
        <tr>
            <th>Driver</th>
            <td>{{ $database['connection'] ?? '—' }}</td>
        </tr>
        <tr>
            <th>Host</th>
            <td>{{ ($database['connection'] ?? '') === 'sqlite' ? 'n/a' : ($database['host'] ?? '—') }}</td>
        </tr>
        <tr>
            <th>Database</th>
            <td>{{ $database['database'] ?? '—' }}</td>
        </tr>
        <tr>
            <th>Username</th>
            <td>{{ ! empty($database['username_set']) ? '•••• (set)' : 'not set' }}</td>
        </tr>
        <tr>
            <th>Password</th>
            <td>{{ ! empty($database['password_set']) ? '•••• (set)' : 'not set' }}</td>
        </tr>
        </tbody>
    </table>

    <form method="post" action="{{ route('install.database-test.run') }}">
        @csrf
        <div class="actions">
            <a class="btn btn-secondary" href="{{ route('install.database') }}">Back</a>
            <button type="submit" class="btn btn-primary">Test connection</button>
        </div>
    </form>
@endsection
