<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>{{ $appName }} Installer — {{ $steps[array_search($currentStep, array_column($steps, 'key'))]['label'] ?? 'Setup' }}</title>
    <style>
        :root {
            --ink: #14213d;
            --muted: #5c6b7a;
            --line: #d7dee7;
            --bg: #f3f6f9;
            --card: #ffffff;
            --accent: #0f6e56;
            --accent-soft: #e6f4ef;
            --danger: #9b1c1c;
            --danger-soft: #fde8e8;
            --ok: #0f6e56;
            --ok-soft: #e6f4ef;
            --warn: #92400e;
            --warn-soft: #fef3c7;
            --radius: 14px;
            --shadow: 0 18px 50px rgba(20, 33, 61, 0.08);
            --font: "Segoe UI", "Helvetica Neue", Helvetica, Arial, sans-serif;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: var(--font);
            color: var(--ink);
            background:
                radial-gradient(circle at top left, rgba(15, 110, 86, 0.12), transparent 32%),
                linear-gradient(180deg, #eef3f7 0%, var(--bg) 100%);
            min-height: 100vh;
        }
        .shell {
            max-width: 1080px;
            margin: 0 auto;
            padding: 32px 20px 48px;
        }
        .brand {
            display: flex;
            align-items: baseline;
            gap: 12px;
            margin-bottom: 24px;
        }
        .brand h1 {
            margin: 0;
            font-size: 1.5rem;
            letter-spacing: -0.02em;
        }
        .brand span {
            color: var(--muted);
            font-size: 0.9rem;
        }
        .grid {
            display: grid;
            grid-template-columns: 280px 1fr;
            gap: 20px;
            align-items: start;
        }
        @media (max-width: 860px) {
            .grid { grid-template-columns: 1fr; }
        }
        .panel, .card {
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
        }
        .panel { padding: 20px; }
        .card { padding: 28px; }
        .panel h2, .card h2 {
            margin: 0 0 8px;
            font-size: 1.15rem;
        }
        .panel ol {
            list-style: none;
            margin: 16px 0 0;
            padding: 0;
        }
        .panel li {
            display: flex;
            gap: 10px;
            align-items: flex-start;
            padding: 10px 0;
            border-top: 1px solid var(--line);
            color: var(--muted);
            font-size: 0.92rem;
        }
        .panel li.active { color: var(--ink); font-weight: 600; }
        .panel li.done { color: var(--ok); }
        .dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            margin-top: 5px;
            background: var(--line);
            flex: none;
        }
        .panel li.active .dot { background: var(--accent); }
        .panel li.done .dot { background: var(--ok); }
        .lead { color: var(--muted); margin: 0 0 20px; line-height: 1.55; }
        .alert {
            border-radius: 10px;
            padding: 12px 14px;
            margin-bottom: 18px;
            font-size: 0.95rem;
        }
        .alert-error { background: var(--danger-soft); color: var(--danger); }
        .alert-ok { background: var(--ok-soft); color: var(--ok); }
        .alert-warn { background: var(--warn-soft); color: var(--warn); }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 8px 0 20px;
            font-size: 0.95rem;
        }
        th, td {
            text-align: left;
            padding: 10px 8px;
            border-bottom: 1px solid var(--line);
            vertical-align: top;
        }
        th { color: var(--muted); font-weight: 600; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.04em; }
        .badge {
            display: inline-block;
            border-radius: 999px;
            padding: 3px 10px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        .badge-ok { background: var(--ok-soft); color: var(--ok); }
        .badge-fail { background: var(--danger-soft); color: var(--danger); }
        label {
            display: block;
            font-size: 0.88rem;
            font-weight: 600;
            margin: 0 0 6px;
        }
        .field { margin-bottom: 16px; }
        input[type="text"], input[type="email"], input[type="password"], input[type="url"], select {
            width: 100%;
            border: 1px solid var(--line);
            border-radius: 10px;
            padding: 11px 12px;
            font: inherit;
            background: #fff;
        }
        .row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
        }
        @media (max-width: 640px) {
            .row { grid-template-columns: 1fr; }
        }
        .actions {
            display: flex;
            gap: 12px;
            justify-content: flex-end;
            margin-top: 24px;
            flex-wrap: wrap;
        }
        .btn {
            appearance: none;
            border: 0;
            border-radius: 999px;
            padding: 11px 18px;
            font: inherit;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .btn-primary { background: var(--accent); color: #fff; }
        .btn-secondary { background: #e8eef4; color: var(--ink); }
        .btn[disabled] { opacity: 0.5; cursor: not-allowed; }
        .license {
            background: #f8fafc;
            border: 1px solid var(--line);
            border-radius: 10px;
            padding: 14px 16px;
            max-height: 220px;
            overflow: auto;
            font-size: 0.9rem;
            line-height: 1.5;
            color: var(--muted);
            white-space: pre-wrap;
        }
        .check {
            display: flex;
            gap: 10px;
            align-items: flex-start;
            margin: 16px 0 8px;
            font-size: 0.95rem;
        }
        code {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 0.88em;
            background: #eef2f6;
            padding: 1px 6px;
            border-radius: 6px;
        }
        .muted { color: var(--muted); }
    </style>
</head>
<body>
<div class="shell">
    <div class="brand">
        <h1>{{ $appName }}</h1>
        <span>Installer · v{{ $version }}</span>
    </div>

    <div class="grid">
        <aside class="panel">
            <h2>Installation</h2>
            <p class="lead" style="margin-bottom: 0;">Complete each step in order. Credentials are never shown in browser responses.</p>
            <ol>
                @foreach ($steps as $step)
                    @php
                        $isCurrent = $step['key'] === $currentStep;
                        $isDone = data_get($state, 'completed.'.$step['key'], false);
                    @endphp
                    <li class="{{ $isCurrent ? 'active' : ($isDone ? 'done' : '') }}">
                        <span class="dot"></span>
                        <span>{{ $step['label'] }}</span>
                    </li>
                @endforeach
            </ol>
        </aside>

        <main class="card">
            @if ($errors->any())
                <div class="alert alert-error">
                    <strong>Could not continue.</strong>
                    <ul style="margin: 8px 0 0; padding-left: 18px;">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if (session('status'))
                <div class="alert alert-ok">{{ session('status') }}</div>
            @endif

            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
