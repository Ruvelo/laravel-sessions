<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="referrer" content="no-referrer">
    <title>@yield('title') · {{ config('app.name') }}</title>
    <style @if (\Illuminate\Support\Facades\Vite::cspNonce()) nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}" @endif>
        @include('sessions::partials.tokens', ['scope' => 'body.ruvelo-sessions'])
        body.ruvelo-sessions { margin: 0; background: var(--sessions-bg); color-scheme: light dark; }
        body.ruvelo-sessions::before { content: ""; position: fixed; inset: 0 0 auto; height: 3px; z-index: 20; background: linear-gradient(90deg, var(--sessions-accent), var(--sessions-accent-2)); }
        .sessions-bar { position: sticky; top: 0; z-index: 10; display: flex; flex-wrap: wrap; align-items: center; gap: .75rem 1.5rem; padding: .75rem max(16px, calc((100% - 72rem) / 2 + 24px)); background: color-mix(in srgb, var(--sessions-bg) 88%, transparent); backdrop-filter: blur(12px); border-bottom: 1px solid var(--sessions-line); font: 400 15px/1.6 var(--sessions-sans); }
        .sessions-bar a.sessions-brand { display: inline-flex; align-items: center; gap: .6rem; font-weight: 600; font-size: .95rem; color: var(--sessions-ink); letter-spacing: -.01em; text-decoration: none; }
        .sessions-mark { display: grid; place-items: center; width: 1.75rem; height: 1.75rem; border-radius: 7px; background: linear-gradient(135deg, var(--sessions-accent), var(--sessions-accent-2)); color: #fff; font-size: .85rem; font-weight: 700; box-shadow: 0 4px 12px -4px color-mix(in srgb, var(--sessions-accent) 60%, transparent); }
        .sessions-foot { max-width: 46rem; margin: 0 auto; padding: 0 16px 2.5rem; color: var(--sessions-text-3); font: 400 .8rem/1.6 var(--sessions-sans); }
        .sessions-foot a { color: inherit; text-decoration: underline; text-underline-offset: 2px; }
    </style>
    @include('sessions::partials.styles', ['embedded' => false])
    @stack('sessions-head')
</head>
<body class="ruvelo-sessions">
    <header class="sessions-bar">
        <a class="sessions-brand" href="{{ url('/') }}"><span class="sessions-mark" aria-hidden="true">{{ mb_strtoupper(mb_substr((string) config('app.name'), 0, 1)) }}</span>{{ config('app.name') }}</a>
    </header>

    @yield('content')

    <footer class="sessions-foot">{{ __('sessions::sessions.powered_by') }} <a href="https://github.com/Ruvelo/laravel-sessions">Laravel Sessions</a> {{ __('sessions::sessions.by_ruvelo') }}</footer>
</body>
</html>
