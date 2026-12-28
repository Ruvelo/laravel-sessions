@once
<style @if (\Illuminate\Support\Facades\Vite::cspNonce()) nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}" @endif>
@if ($embedded ?? false)
    /* Inside your layout: your site's colours through the --ruvelo-* variables, the rest worked out from them. */
    :where(.ruvelo-sessions) {
        --sessions-bg: var(--ruvelo-bg, #ffffff);
        --sessions-ink: var(--ruvelo-ink, #16162a);
        --sessions-line: var(--ruvelo-line, color-mix(in srgb, var(--sessions-ink) 12%, var(--sessions-bg)));
        --sessions-accent: var(--ruvelo-accent, #3d4eff);
        --sessions-on-accent: var(--ruvelo-on-accent, #ffffff);
        --sessions-subtle: color-mix(in srgb, var(--sessions-ink) 3%, var(--sessions-bg));
        --sessions-muted: color-mix(in srgb, var(--sessions-ink) 6%, var(--sessions-bg));
        --sessions-text-2: var(--ruvelo-muted, color-mix(in srgb, var(--sessions-ink) 72%, var(--sessions-bg)));
        --sessions-text-3: color-mix(in srgb, var(--sessions-text-2) 75%, var(--sessions-bg));
        --sessions-accent-2: var(--ruvelo-accent-2, var(--sessions-accent));
        --sessions-accent-ink: color-mix(in srgb, var(--sessions-accent) 80%, var(--sessions-ink));
        --sessions-accent-soft: color-mix(in srgb, var(--sessions-accent) 12%, var(--sessions-bg));
        --sessions-danger: #e5384f;
        --sessions-danger-soft: color-mix(in srgb, #e5384f 14%, var(--sessions-bg));
        --sessions-warn: color-mix(in srgb, #c27a00 75%, var(--sessions-ink));
        --sessions-warn-soft: color-mix(in srgb, #f5a623 16%, var(--sessions-bg));
        --sessions-ok: color-mix(in srgb, #1fa463 75%, var(--sessions-ink));
        --sessions-radius: var(--ruvelo-radius, 8px);
        --sessions-radius-lg: calc(var(--sessions-radius) * 1.75);
        --sessions-sans: var(--ruvelo-font, ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif);
        --sessions-mono: var(--ruvelo-mono, ui-monospace, "SF Mono", "Cascadia Code", Menlo, Consolas, monospace);
    }
@else
    @include('sessions::partials.tokens', ['scope' => '.sessions-page', 'system' => 'body.ruvelo-sessions .sessions-page, .sessions-page.sessions-theme-system', 'yours' => $yours ?? false])
@endif
    .sessions-page { color: var(--sessions-ink); font: 400 15px/1.6 var(--sessions-sans); -webkit-font-smoothing: antialiased; }
    .sessions-page.sessions-embed { font: inherit; }
    .sessions-page *, .sessions-page *::before, .sessions-page *::after { box-sizing: border-box; }
    .sessions-page a { color: var(--sessions-accent); text-decoration: none; }
    .sessions-page a:hover { text-decoration: underline; text-underline-offset: 3px; }
    .sessions-page :focus-visible { outline: 2px solid var(--sessions-accent); outline-offset: 2px; border-radius: 4px; }
    .sessions-page .sessions-sr { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0; }
    .sessions-page h1, .sessions-page h2 { font-family: var(--sessions-sans); font-weight: 600; letter-spacing: -.02em; line-height: 1.25; color: var(--sessions-ink); }
    .sessions-page h1 { font-size: 1.875rem; margin: 0; }
    .sessions-page h2 { font-size: 1rem; margin: 0; }
    .sessions-page p { margin: 0; }

    .sessions-main { max-width: 46rem; margin: 0 auto; padding: 2.5rem 16px 4rem; }
    .sessions-main--narrow { max-width: 34rem; }
    .sessions-head { margin-bottom: 1.75rem; }
    .sessions-sub { margin-top: .35rem !important; color: var(--sessions-text-3); font-size: .9rem; max-width: 36rem; }

    .sessions-flash { display: flex; align-items: center; gap: .6rem; background: var(--sessions-subtle); border: 1px solid var(--sessions-line); padding: .6rem .9rem; border-radius: var(--sessions-radius); margin: 0 0 1.5rem !important; font-size: .9rem; }
    .sessions-flash::before { content: ""; width: .5rem; height: .5rem; border-radius: 50%; background: var(--sessions-accent); flex: none; }

    .sessions-btn { display: inline-flex; align-items: center; justify-content: center; gap: .45rem; font: 500 .875rem/1 var(--sessions-sans); padding: .6rem .95rem; border-radius: var(--sessions-radius); border: 1px solid var(--sessions-accent); background: var(--sessions-accent); color: var(--sessions-on-accent); cursor: pointer; box-shadow: 0 6px 16px -8px color-mix(in srgb, var(--sessions-accent) 70%, transparent); text-decoration: none; }
    .sessions-btn:hover { background: var(--sessions-accent-ink); border-color: var(--sessions-accent-ink); }
    .sessions-page a.sessions-btn { color: var(--sessions-on-accent); }
    .sessions-page a.sessions-btn:hover { text-decoration: none; }
    .sessions-btn--quiet, .sessions-page a.sessions-btn--quiet { background: var(--sessions-bg); color: var(--sessions-ink); border-color: var(--sessions-line); box-shadow: none; }
    .sessions-btn--quiet:hover, .sessions-page a.sessions-btn--quiet:hover { background: var(--sessions-subtle); border-color: var(--sessions-text-3); color: var(--sessions-ink); }
    .sessions-btn--danger { background: var(--sessions-danger); border-color: var(--sessions-danger); color: #fff; box-shadow: 0 6px 16px -8px color-mix(in srgb, var(--sessions-danger) 70%, transparent); }
    .sessions-btn--danger:hover { background: color-mix(in srgb, var(--sessions-danger) 85%, #000); border-color: color-mix(in srgb, var(--sessions-danger) 85%, #000); }
    .sessions-btn--small { padding: .45rem .75rem; font-size: .8rem; }
    .sessions-btn--quiet.sessions-btn--small:hover { color: var(--sessions-danger); border-color: color-mix(in srgb, var(--sessions-danger) 35%, transparent); background: var(--sessions-danger-soft); }

    .sessions-block + .sessions-block { margin-top: 2.5rem; }
    .sessions-block-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem 1rem; padding-bottom: .75rem; border-bottom: 1px solid var(--sessions-line); }
    .sessions-block-head form { margin: 0; }
    .sessions-list, .sessions-history { list-style: none; margin: 0; padding: 0; display: grid; gap: .25rem; }
    .sessions-list { margin-top: .75rem; }
    .sessions-item { display: grid; grid-template-columns: 2.5rem minmax(0, 1fr) auto; gap: .9rem; align-items: center; padding: .9rem 1rem; border-radius: var(--sessions-radius-lg); border: 1px solid transparent; }
    .sessions-item:hover { background: var(--sessions-subtle); }
    .sessions-item.sessions-item--current { background: color-mix(in srgb, var(--sessions-accent-soft) 60%, transparent); }
    .sessions-item form { margin: 0; }
    .sessions-device { display: grid; place-items: center; width: 2.5rem; height: 2.5rem; border-radius: 999px; background: var(--sessions-muted); color: var(--sessions-text-2); }
    .sessions-item.sessions-item--current .sessions-device { background: var(--sessions-accent-soft); color: var(--sessions-accent-ink); }
    .sessions-device svg { width: 1.15rem; height: 1.15rem; }
    .sessions-body { min-width: 0; }
    .sessions-title { display: flex; flex-wrap: wrap; align-items: center; gap: .35rem .5rem; font-weight: 500; color: var(--sessions-ink); line-height: 1.4; overflow-wrap: anywhere; }
    .sessions-meta { display: flex; flex-wrap: wrap; align-items: center; gap: .15rem .5rem; margin-top: .25rem !important; color: var(--sessions-text-3); font-size: .8rem; }
    .sessions-meta > * + *::before { content: "·"; margin-right: .5rem; }
    .sessions-chip { display: inline-block; padding: .05rem .55rem; border-radius: 999px; background: var(--sessions-muted); color: var(--sessions-text-2); font-size: .75rem; font-weight: 500; }
    .sessions-chip--accent { background: var(--sessions-accent-soft); color: var(--sessions-accent-ink); }
    .sessions-chip--warn { background: var(--sessions-warn-soft); color: var(--sessions-warn); }
    .sessions-chip--danger { background: var(--sessions-danger-soft); color: var(--sessions-danger); }

    .sessions-history { margin-top: .5rem; }
    .sessions-history-item { display: grid; grid-template-columns: 1rem minmax(0, 1fr); gap: .75rem; padding: .7rem .25rem; border-bottom: 1px solid var(--sessions-line); }
    .sessions-history-item:last-child { border-bottom: 0; }
    .sessions-dot { width: .5rem; height: .5rem; margin-top: .5rem; border-radius: 50%; background: var(--sessions-ok); }
    .sessions-history-item.sessions-history-item--failed .sessions-dot { background: var(--sessions-danger); }
    .sessions-history-item .sessions-title { font-size: .9rem; }

    .sessions-empty { padding: 1.5rem 0 .5rem; color: var(--sessions-text-3); font-size: .9rem; }

    .sessions-card { display: grid; grid-template-columns: 2.5rem minmax(0, 1fr); gap: .9rem; align-items: center; padding: 1rem; margin: 1.25rem 0 1.5rem; border: 1px solid var(--sessions-line); border-radius: var(--sessions-radius-lg); background: var(--sessions-subtle); }
    .sessions-actions { display: flex; flex-wrap: wrap; gap: .5rem; }
    .sessions-actions form { margin: 0; }
    .sessions-note { margin-top: 1.25rem !important; color: var(--sessions-text-3); font-size: .85rem; }

    @media (max-width: 40rem) {
        .sessions-main { padding-top: 1.5rem; }
        .sessions-page h1 { font-size: 1.5rem; }
        .sessions-item { grid-template-columns: 2.25rem minmax(0, 1fr); padding: .85rem .75rem; gap: .75rem; }
        .sessions-item > form { grid-column: 2; }
        .sessions-device { width: 2.25rem; height: 2.25rem; }
    }
</style>
@endonce
