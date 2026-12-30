@extends('errors.layout', ['branded' => false])

@section('code', 'Error 500')
@section('title', 'Something went wrong')
@section('message', 'We ran into a problem on our side. Please try again in a moment.')

@section('actions')
    <a class="button" href="/">Go to homepage</a>
@endsection
