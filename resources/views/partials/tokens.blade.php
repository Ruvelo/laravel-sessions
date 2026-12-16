{{-- Ruvelo house style tokens, scoped to {{ $scope }} so nothing leaks into the host app. Override any --sessions-* variable to re-theme.
     Dark when the page says so (a `dark` class or data-theme="dark" on <html>, as the starter kits and Filament do). The system setting
     only counts for $system: the package's own layout, and lists that ask for it. Embedded in a light-only app, the list stays light. --}}
{{ $scope }} {
    --sessions-bg: #ffffff;
    --sessions-subtle: #f8f8fc;
    --sessions-muted: #f0f0f7;
    --sessions-line: #e4e4ef;
    --sessions-ink: #16162a;
    --sessions-text-2: #4b4b63;
    --sessions-text-3: #74748b;
    --sessions-accent: #3d4eff;
    --sessions-accent-2: #a78bfa;
    --sessions-accent-ink: #2b38d6;
    --sessions-accent-soft: #eef0ff;
    --sessions-on-accent: #ffffff;
    --sessions-danger: #e5384f;
    --sessions-danger-soft: #fdecef;
    --sessions-warn: #9a5b00;
    --sessions-warn-soft: #fff4e0;
    --sessions-ok: #1f8a4c;
    --sessions-radius: 8px;
    --sessions-radius-lg: 14px;
    --sessions-sans: "Geist", ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
    --sessions-mono: "Geist Mono", ui-monospace, "SF Mono", "Cascadia Code", Menlo, Consolas, monospace;
}
@media (prefers-color-scheme: dark) {
    :root:not([data-theme="light"]):not(.light) :is({{ $system ?? $scope }}) {
        --sessions-bg: #11111c;
        --sessions-subtle: #171725;
        --sessions-muted: #1f1f30;
        --sessions-line: #2a2a3f;
        --sessions-ink: #f1f1f8;
        --sessions-text-2: #b6b6cc;
        --sessions-text-3: #8787a3;
        --sessions-accent: #8f9bff;
        --sessions-accent-2: #c4b5fd;
        --sessions-accent-ink: #b3bbff;
        --sessions-accent-soft: #1e2150;
        --sessions-on-accent: #0b0b1a;
        --sessions-danger: #ff6b80;
        --sessions-danger-soft: #331520;
        --sessions-warn: #ffc46b;
        --sessions-warn-soft: #33260f;
        --sessions-ok: #5fd394;
    }
}
:root[data-theme="dark"] {{ $scope }}, :root.dark {{ $scope }} {
    --sessions-bg: #11111c;
    --sessions-subtle: #171725;
    --sessions-muted: #1f1f30;
    --sessions-line: #2a2a3f;
    --sessions-ink: #f1f1f8;
    --sessions-text-2: #b6b6cc;
    --sessions-text-3: #8787a3;
    --sessions-accent: #8f9bff;
    --sessions-accent-2: #c4b5fd;
    --sessions-accent-ink: #b3bbff;
    --sessions-accent-soft: #1e2150;
    --sessions-on-accent: #0b0b1a;
    --sessions-danger: #ff6b80;
    --sessions-danger-soft: #331520;
    --sessions-warn: #ffc46b;
    --sessions-warn-soft: #33260f;
    --sessions-ok: #5fd394;
}
