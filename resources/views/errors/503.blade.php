@extends('errors.layout', ['branded' => false])

@section('code', 'Error 503')
@section('title', 'Temporarily unavailable')
@section('message', 'The site is briefly unavailable. Please check back soon.')

@section('actions')
    <a class="button" href="/">Go to homepage</a>
@endsection
