@extends('layouts.customer')
@section('title','Forgot password')
@section('content')
<h1>Reset password</h1>
<form method="post" action="{{ route('customer.password.email') }}">@csrf
<label>Email</label><input type="email" name="email" value="{{ old('email') }}" required>
<button type="submit">Email reset link</button>
</form>
@endsection