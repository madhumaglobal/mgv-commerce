@extends('errors.layout', ['branded' => true])

@section('code', 'Error 404')
@section('title', 'Page not found')
@section('message', 'The page you are looking for may have moved or no longer exists.')

@section('actions')
    <a class="button" href="/">Go to homepage</a>
    <a class="button secondary" href="/products">Browse products</a>
@endsection
