@extends('layouts.customer')
@section('title','Profile')
@section('content')
<h1>Your profile</h1>
<form method="post" action="{{ route('customer.profile.update') }}">@csrf @method('PATCH')
<label>Name</label><input name="name" value="{{ old('name', $customer->name) }}" required>
<label>Email</label><input type="email" name="email" value="{{ old('email', $customer->email) }}" required>
<label>Phone</label><input name="phone" value="{{ old('phone', $customer->phone) }}">
<button type="submit">Save profile</button>
</form>
<hr style="margin:24px 0;border:0;border-top:1px solid #d7dee7">
<form method="post" action="{{ route('customer.profile.password') }}">@csrf @method('PUT')
<label>Current password</label><input type="password" name="current_password" required>
<label>New password</label><input type="password" name="password" required>
<label>Confirm password</label><input type="password" name="password_confirmation" required>
<button type="submit">Update password</button>
</form>
@endsection