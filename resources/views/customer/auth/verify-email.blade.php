@extends('layouts.customer')
@section('title','Verify email')
@section('content')
<h1>Verify your email</h1>
<p class="muted">We sent a verification link to your email address.</p>
<form method="post" action="{{ route('customer.verification.send') }}">@csrf<button type="submit">Resend link</button></form>
@endsection