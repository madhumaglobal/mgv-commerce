@extends('errors.layout', ['branded' => true])

@section('code', 'Error 419')
@section('title', 'Page expired')
@section('message', 'Your session timed out. Go back, refresh the page and try again.')

@section('actions')
    <a class="button" href="/">Go to homepage</a>
@endsection
