@extends('layouts.customer')
@section('title','Reset password')
@section('content')
<h1>Choose a new password</h1>
<form method="post" action="{{ route('customer.password.store') }}">@csrf
<input type="hidden" name="token" value="{{ $token }}">
<label>Email</label><input type="email" name="email" value="{{ old('email', $email) }}" required>
<label>Password</label><input type="password" name="password" required>
<label>Confirm password</label><input type="password" name="password_confirmation" required>
<button type="submit">Reset password</button>
</form>
@endsection