{{--
    Every page extends this. Without a layout of yours (SESSIONS_LAYOUT or
    RUVELO_LAYOUT) the pages stand on their own; with one, they sit inside
    that layout's `section`, under your header, in your colours.
--}}
@if ($sessionsHost)
    @if ($sessionsHead)
        @section($sessionsHead)
            {!! View::yieldContent($sessionsHead) !!}
            @include('sessions::partials.styles', ['embedded' => true])
            @stack('sessions-head')
        @overwrite
    @endif
    {{-- The page's own `content` is printed first, so your section may be called `content` too. --}}
    @section($sessionsSection)
        <div class="ruvelo-sessions ruvelo-sessions--embedded">
            @unless ($sessionsHead)
                @include('sessions::partials.styles', ['embedded' => true])
                @stack('sessions-head')
            @endunless
            @yield('content')
        </div>
    @overwrite
@endif
@extends($sessionsHost ?? 'sessions::standalone')
