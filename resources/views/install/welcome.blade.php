@extends('install.layout')

@section('content')
    <h2>Welcome to MGV Commerce</h2>
    <p class="lead">
        This wizard installs MGV Commerce on your hosting without manually editing application files.
        You will configure the database, create your store, and set up an administrator account.
    </p>

    <h3 style="margin: 0 0 8px; font-size: 1rem;">License</h3>
    <div class="license">MIT License

Copyright (c) Madhuma Global Ventures Pvt. Ltd.

Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT.</div>

    <form method="post" action="{{ route('install.welcome.accept') }}">
        @csrf
        <label class="check">
            <input type="checkbox" name="accepted" value="1" required>
            <span>I agree to the license terms and want to install MGV Commerce on this server.</span>
        </label>

        <div class="actions">
            <button type="submit" class="btn btn-primary">Start installation</button>
        </div>
    </form>
@endsection
