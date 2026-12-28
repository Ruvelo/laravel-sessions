{{-- Ruvelo house style tokens, scoped to {{ $scope }} so nothing leaks into the host app. Override any --sessions-* variable to re-theme.
     Dark when the page says so (a `dark` class or data-theme="dark" on <html>, as the starter kits and Filament do). The system setting
     only counts for $system: the package's own layout, and lists that ask for it. Embedded in a light-only app, the list stays light.
     With $yours (the list in a page of yours), your --ruvelo-* variables win when you set them; unset, nothing changes. --}}
@php($yours = $yours ?? false)
@php($v = fn (string $value, string $ruvelo): string => $yours ? $ruvelo : $value)
{{ $scope }} {
    --sessions-bg: {!! $v('#ffffff', 'var(--ruvelo-bg, #ffffff)') !!};
    --sessions-subtle: #f8f8fc;
    --sessions-muted: #f0f0f7;
    --sessions-line: {!! $v('#e4e4ef', 'var(--ruvelo-line, #e4e4ef)') !!};
    --sessions-ink: {!! $v('#16162a', 'var(--ruvelo-ink, #16162a)') !!};
    --sessions-text-2: {!! $v('#4b4b63', 'var(--ruvelo-muted, #4b4b63)') !!};
    --sessions-text-3: #74748b;
    --sessions-accent: {!! $v('#3d4eff', 'var(--ruvelo-accent, #3d4eff)') !!};
    --sessions-accent-2: #a78bfa;
    --sessions-accent-ink: {!! $v('#2b38d6', 'var(--ruvelo-accent, #2b38d6)') !!};
    --sessions-accent-soft: {!! $v('#eef0ff', 'color-mix(in srgb, var(--ruvelo-accent, #eef0ff) 12%, #eef0ff)') !!};
    --sessions-on-accent: {!! $v('#ffffff', 'var(--ruvelo-on-accent, #ffffff)') !!};
    --sessions-danger: #e5384f;
    --sessions-danger-soft: #fdecef;
    --sessions-warn: #9a5b00;
    --sessions-warn-soft: #fff4e0;
    --sessions-ok: #1f8a4c;
    --sessions-radius: {!! $v('8px', 'var(--ruvelo-radius, 8px)') !!};
    --sessions-radius-lg: {!! $v('14px', 'calc(var(--ruvelo-radius, 8px) * 1.75)') !!};
    --sessions-sans: {!! $v('"Geist", ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif', 'var(--ruvelo-font, "Geist", ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif)') !!};
    --sessions-mono: {!! $v('"Geist Mono", ui-monospace, "SF Mono", "Cascadia Code", Menlo, Consolas, monospace', 'var(--ruvelo-mono, "Geist Mono", ui-monospace, "SF Mono", "Cascadia Code", Menlo, Consolas, monospace)') !!};
}
@media (prefers-color-scheme: dark) {
    :root:not([data-theme="light"]):not(.light) :is({{ $system ?? $scope }}) {
        --sessions-bg: {!! $v('#11111c', 'var(--ruvelo-bg, #11111c)') !!};
        --sessions-subtle: #171725;
        --sessions-muted: #1f1f30;
        --sessions-line: {!! $v('#2a2a3f', 'var(--ruvelo-line, #2a2a3f)') !!};
        --sessions-ink: {!! $v('#f1f1f8', 'var(--ruvelo-ink, #f1f1f8)') !!};
        --sessions-text-2: {!! $v('#b6b6cc', 'var(--ruvelo-muted, #b6b6cc)') !!};
        --sessions-text-3: #8787a3;
        --sessions-accent: {!! $v('#8f9bff', 'var(--ruvelo-accent, #8f9bff)') !!};
        --sessions-accent-2: #c4b5fd;
        --sessions-accent-ink: {!! $v('#b3bbff', 'var(--ruvelo-accent, #b3bbff)') !!};
        --sessions-accent-soft: {!! $v('#1e2150', 'color-mix(in srgb, var(--ruvelo-accent, #1e2150) 12%, #1e2150)') !!};
        --sessions-on-accent: {!! $v('#0b0b1a', 'var(--ruvelo-on-accent, #0b0b1a)') !!};
        --sessions-danger: #ff6b80;
        --sessions-danger-soft: #331520;
        --sessions-warn: #ffc46b;
        --sessions-warn-soft: #33260f;
        --sessions-ok: #5fd394;
    }
}
:root[data-theme="dark"] {{ $scope }}, :root.dark {{ $scope }} {
    --sessions-bg: {!! $v('#11111c', 'var(--ruvelo-bg, #11111c)') !!};
    --sessions-subtle: #171725;
    --sessions-muted: #1f1f30;
    --sessions-line: {!! $v('#2a2a3f', 'var(--ruvelo-line, #2a2a3f)') !!};
    --sessions-ink: {!! $v('#f1f1f8', 'var(--ruvelo-ink, #f1f1f8)') !!};
    --sessions-text-2: {!! $v('#b6b6cc', 'var(--ruvelo-muted, #b6b6cc)') !!};
    --sessions-text-3: #8787a3;
    --sessions-accent: {!! $v('#8f9bff', 'var(--ruvelo-accent, #8f9bff)') !!};
    --sessions-accent-2: #c4b5fd;
    --sessions-accent-ink: {!! $v('#b3bbff', 'var(--ruvelo-accent, #b3bbff)') !!};
    --sessions-accent-soft: {!! $v('#1e2150', 'color-mix(in srgb, var(--ruvelo-accent, #1e2150) 12%, #1e2150)') !!};
    --sessions-on-accent: {!! $v('#0b0b1a', 'var(--ruvelo-on-accent, #0b0b1a)') !!};
    --sessions-danger: #ff6b80;
    --sessions-danger-soft: #331520;
    --sessions-warn: #ffc46b;
    --sessions-warn-soft: #33260f;
    --sessions-ok: #5fd394;
}
