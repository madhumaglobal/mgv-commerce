@extends('layouts.customer')
@section('title','Register')
@section('content')
<h1>Create customer account</h1>
<form method="post" action="{{ route('customer.register.store') }}">@csrf
<label>Name</label><input name="name" value="{{ old('name') }}" required>
<label>Email</label><input type="email" name="email" value="{{ old('email') }}" required>
<label>Password</label><input type="password" name="password" required>
<label>Confirm password</label><input type="password" name="password_confirmation" required>
<button type="submit">Register</button>
</form>
<p class="muted">Already have an account? <a href="{{ route('customer.login') }}">Sign in</a></p>
@endsection