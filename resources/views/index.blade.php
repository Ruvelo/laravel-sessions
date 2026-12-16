@extends($sessionsLayout)

@section('title', 'Sessions')

@section($sessionsSection)
@include('sessions::partials.styles')
<div class="sessions-page">
    <main class="sessions-main">
        @include('sessions::partials.flash')

        <div class="sessions-head">
            <h1>Sessions</h1>
            <p class="sessions-sub">These browsers are signed in to your account. If you don't recognise one, sign it out, then change your password.</p>
        </div>

        @include('sessions::partials.sessions', ['sessions' => $sessions])
        @include('sessions::partials.history', ['signIns' => $signIns])
    </main>
</div>
@endsection
