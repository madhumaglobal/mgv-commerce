@extends('errors.layout', ['branded' => true])

@section('code', 'Error 403')
@section('title', 'Access denied')
@section('message', 'You do not have permission to view this page.')

@section('actions')
    <a class="button" href="/">Go to homepage</a>
@endsection
