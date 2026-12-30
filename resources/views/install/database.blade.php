@extends('install.layout')

@section('content')
    <h2>Database configuration</h2>
    <p class="lead">Enter database settings for this installation. Passwords are stored only in the encrypted session until the connection test succeeds, then written server-side to <code>.env</code>.</p>

    <form method="post" action="{{ route('install.database.save') }}" id="database-form">
        @csrf

        <div class="field">
            <label for="connection">Database driver</label>
            <select name="connection" id="connection">
                <option value="mysql" @selected(($database['connection'] ?? '') === 'mysql')>MySQL / MariaDB</option>
                <option value="sqlite" @selected(($database['connection'] ?? '') === 'sqlite')>SQLite</option>
            </select>
        </div>

        <div class="row mysql-only">
            <div class="field">
                <label for="host">Host</label>
                <input type="text" name="host" id="host" value="{{ old('host', $database['host'] ?? '127.0.0.1') }}">
            </div>
            <div class="field">
                <label for="port">Port</label>
                <input type="text" name="port" id="port" value="{{ old('port', $database['port'] ?? '3306') }}">
            </div>
        </div>

        <div class="field">
            <label for="database">Database name / SQLite file</label>
            <input type="text" name="database" id="database" value="{{ old('database', $database['database'] ?? 'mgv_commerce') }}" required>
            <p class="muted" style="margin: 6px 0 0; font-size: 0.85rem;">For SQLite, use a filename such as <code>mgv.sqlite</code> (created under <code>database/</code>).</p>
        </div>

        <div class="row mysql-only">
            <div class="field">
                <label for="username">Username</label>
                <input type="text" name="username" id="username" value="{{ old('username') }}" autocomplete="off">
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input type="password" name="password" id="password" value="" autocomplete="new-password">
            </div>
        </div>

        <div class="actions">
            <a class="btn btn-secondary" href="{{ route('install.permissions') }}">Back</a>
            <button type="submit" class="btn btn-primary">Save and continue</button>
        </div>
    </form>

    <script>
        (function () {
            const select = document.getElementById('connection');
            const mysqlFields = document.querySelectorAll('.mysql-only');
            const sync = () => {
                const mysql = select.value === 'mysql';
                mysqlFields.forEach((el) => { el.style.display = mysql ? '' : 'none'; });
            };
            select.addEventListener('change', sync);
            sync();
        })();
    </script>
@endsection
