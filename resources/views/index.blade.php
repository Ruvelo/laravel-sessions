@extends('sessions::layout')

@section('title', __('sessions::sessions.title'))

@section('content')
<div class="sessions-page">
    <main class="sessions-main">
        @include('sessions::partials.flash')

        <div class="sessions-head">
            <h1>{{ __('sessions::sessions.title') }}</h1>
            <p class="sessions-sub">{{ __('sessions::sessions.intro') }}</p>
        </div>

        @include('sessions::partials.sessions', ['sessions' => $sessions])
        @include('sessions::partials.history', ['signIns' => $signIns])
    </main>
</div>
@endsection
