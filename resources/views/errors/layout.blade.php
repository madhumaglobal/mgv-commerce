<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @class(['dark' => $errorMode === 'dark'])>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') · {{ $errorStore }}</title>
    <link rel="icon" href="{{ $errorFavicon }}">
    @if ($errorMode === 'device')
        <script data-color-mode-init>document.documentElement.classList.toggle('dark', window.matchMedia('(prefers-color-scheme: dark)').matches);</script>
    @elseif ($errorMode === 'toggle')
        <script data-color-mode-init>try { document.documentElement.classList.toggle('dark', localStorage.getItem('mgv-color-mode') === 'dark'); } catch (e) {}</script>
    @endif
    <style>
        {!! $errorCss !!}
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 1.5rem; background: var(--color-sf-canvas); color: var(--color-sf-ink); font-family: ui-sans-serif, system-ui, -apple-system, 'Segoe UI', sans-serif; text-align: center; -webkit-font-smoothing: antialiased; }
        main { width: 100%; max-width: 30rem; }
        .brand { display: inline-flex; align-items: center; gap: .6rem; margin-bottom: 2.5rem; color: inherit; font-size: 1.1rem; font-weight: 600; text-decoration: none; }
        .brand img { height: 2.25rem; width: auto; max-width: 14rem; object-fit: contain; }
        html:not(.dark) .brand .logo-dark, .dark .brand .logo-light { display: none; }
        .code { display: inline-block; margin: 0 0 1rem; padding: .25rem .75rem; border-radius: 999px; background: color-mix(in srgb, var(--color-sf-accent) 12%, transparent); color: var(--color-sf-accent); font-size: .8rem; font-weight: 600; letter-spacing: .04em; }
        h1 { margin: 0; font-size: clamp(1.75rem, 5vw, 2.25rem); line-height: 1.15; letter-spacing: -.02em; }
        .message { margin: 1rem 0 2rem; line-height: 1.6; opacity: .7; }
        .actions { display: flex; flex-wrap: wrap; justify-content: center; gap: .75rem; }
        .button { display: inline-flex; align-items: center; min-height: 2.75rem; padding: 0 1.25rem; border: 1px solid transparent; border-radius: var(--sf-radius); background: var(--color-sf-accent); color: var(--color-sf-on-accent); font-size: .9rem; font-weight: 600; text-decoration: none; }
        .button.secondary { border-color: var(--color-sf-line); background: var(--color-sf-panel); color: var(--color-sf-ink); }
    </style>
</head>
<body>
    <main>
        <a class="brand" href="/" aria-label="{{ $errorStore }}">
            @if ($errorLogo === $errorDarkLogo)
                <img src="{{ $errorLogo }}" alt="">
            @else
                <img class="logo-light" src="{{ $errorLogo }}" alt="">
                <img class="logo-dark" src="{{ $errorDarkLogo }}" alt="">
            @endif
            @if ($errorShowStoreName)
                {{ $errorStore }}
            @endif
        </a>
        <div>
            <span class="code">@yield('code')</span>
            <h1>@yield('title')</h1>
            <p class="message">@yield('message')</p>
            @hasSection('actions')
                <div class="actions">@yield('actions')</div>
            @endif
        </div>
    </main>
</body>
</html>
