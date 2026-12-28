@include('sessions::partials.styles', ['embedded' => false, 'yours' => true])
<div {{ $attributes->class(['sessions-page', 'sessions-embed', 'sessions-theme-system' => $theme === 'system']) }}>
    @include('sessions::partials.flash')
    @include('sessions::partials.sessions', ['sessions' => $sessions, 'heading' => $heading])
    @if ($history)
        @include('sessions::partials.history', ['signIns' => $signIns])
    @endif
</div>
