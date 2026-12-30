<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Account') — {{ config('app.name') }}</title>
    <style>
        :root { --ink:#14213d; --muted:#5c6b7a; --line:#d7dee7; --bg:#f7f4ef; --accent:#1d4f91; --danger:#9b1c1c; }
        *{box-sizing:border-box} body{margin:0;font-family:Georgia,serif;background:var(--bg);color:var(--ink)}
        .top{display:flex;justify-content:space-between;align-items:center;padding:14px 20px;background:#fff;border-bottom:1px solid var(--line)}
        .top a{color:var(--ink);text-decoration:none;margin-right:14px}
        .wrap{max-width:560px;margin:32px auto;padding:0 16px}
        .card{background:#fff;border:1px solid var(--line);border-radius:12px;padding:24px}
        .alert{padding:10px 12px;border-radius:8px;margin-bottom:14px;background:#e8eef8;color:var(--accent)}
        .alert-error{background:#fde8e8;color:var(--danger)}
        label{display:block;font-weight:600;margin:0 0 6px;font-size:.9rem;font-family:Segoe UI,sans-serif}
        input{width:100%;padding:10px 12px;border:1px solid var(--line);border-radius:8px;margin-bottom:12px;font:inherit}
        button,.btn{appearance:none;border:0;background:var(--accent);color:#fff;padding:10px 16px;border-radius:8px;font-weight:600;cursor:pointer;text-decoration:none;display:inline-block;font-family:Segoe UI,sans-serif}
        .muted{color:var(--muted);font-family:Segoe UI,sans-serif;font-size:.9rem}
    </style>
</head>
<body>
<header class="top">
    <div><strong>{{ config('app.name') }}</strong>
        @auth('customer')
            <a href="{{ route('customer.profile.edit') }}">Profile</a>
        @else
            <a href="{{ route('customer.login') }}">Login</a>
            <a href="{{ route('customer.register') }}">Register</a>
        @endauth
    </div>
    <div>
        @auth('customer')
            <form method="post" action="{{ route('customer.logout') }}">@csrf<button type="submit">Log out</button></form>
        @endauth
    </div>
</header>
<main class="wrap">
    @if (session('status'))<div class="alert">{{ session('status') }}</div>@endif
    @if ($errors->any())
        <div class="alert alert-error"><ul style="margin:0;padding-left:18px">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    <div class="card">@yield('content')</div>
</main>
</body>
</html>
