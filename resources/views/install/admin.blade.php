@extends('install.layout')

@section('content')
    <h2>Admin account creation</h2>
    <p class="lead">Create the first administrator. Use a strong password (minimum 12 characters).</p>

    <form method="post" action="{{ route('install.admin.save') }}">
        @csrf
        <div class="field">
            <label for="name">Full name</label>
            <input type="text" id="name" name="name" value="{{ old('name') }}" required>
        </div>
        <div class="field">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" required autocomplete="username">
        </div>
        <div class="row">
            <div class="field">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required minlength="12" autocomplete="new-password">
            </div>
            <div class="field">
                <label for="password_confirmation">Confirm password</label>
                <input type="password" id="password_confirmation" name="password_confirmation" required minlength="12" autocomplete="new-password">
            </div>
        </div>

        <div class="actions">
            <a class="btn btn-secondary" href="{{ route('install.store') }}">Back</a>
            <button type="submit" class="btn btn-primary">Create admin</button>
        </div>
    </form>
@endsection
