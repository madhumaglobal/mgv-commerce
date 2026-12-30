@extends('layouts.customer')
@section('title','Login')
@section('content')
<h1>Customer login</h1>
<form method="post" action="{{ route('customer.login.store') }}">@csrf
<label>Email</label><input type="email" name="email" value="{{ old('email') }}" required>
<label>Password</label><input type="password" name="password" required>
<label><input type="checkbox" name="remember" value="1"> Remember me</label>
<div style="margin-top:12px"><button type="submit">Sign in</button></div>
</form>
<p class="muted"><a href="{{ route('customer.password.request') }}">Forgot password?</a> · <a href="{{ route('customer.register') }}">Register</a></p>
@endsection