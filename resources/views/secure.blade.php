@extends($sessionsLayout)

@section('title', __('sessions::sessions.secure.title'))

@section($sessionsSection)
@include('sessions::partials.styles')
<div class="sessions-page">
    <main class="sessions-main sessions-main--narrow">
        @include('sessions::partials.flash')

        @php($label = $session->deviceLabel())
        @php($automation = $session->automation())

        @if ($session->ended_at === null)
            <div class="sessions-head">
                <h1>{{ __('sessions::sessions.secure.was_this_you') }}</h1>
                <p class="sessions-sub">{{ __('sessions::sessions.secure.new_device') }}</p>
            </div>
        @else
            <div class="sessions-head">
                <h1>{{ __('sessions::sessions.secure.signed_out') }}</h1>
                <p class="sessions-sub">{{ __('sessions::sessions.secure.signed_out_body') }}</p>
            </div>
        @endif

        <div class="sessions-card">
            <span class="sessions-device">@include('sessions::partials.icon', ['type' => $session->deviceIcon()])</span>
            <div class="sessions-body">
                <p class="sessions-title">
                    <span>{{ $label }}</span>
                    @if ($automation !== null)
                        <span class="sessions-chip sessions-chip--warn">{{ $automation }}</span>
                    @endif
                </p>
                <p class="sessions-meta">
                    @if ($session->location)<span>{{ $session->location }}</span>@endif
                    @if ($session->ip_address !== null)
                        <span>{{ __('sessions::sessions.ip', ['ip' => $session->ip_address]) }}</span>
                    @endif
                    <span>@include('sessions::partials.time', ['at' => $session->created_at, 'label' => 'sessions::sessions.active.signed_in_ago'])</span>
                </p>
            </div>
        </div>

        @if ($session->ended_at === null)
            <div class="sessions-actions">
                <form method="post" action="{{ $action }}">
                    @csrf
                    <button type="submit" class="sessions-btn sessions-btn--danger">{{ __('sessions::sessions.secure.sign_out') }}</button>
                </form>
                @if ($others > 1)
                    <form method="post" action="{{ $action }}">
                        @csrf
                        <input type="hidden" name="scope" value="all">
                        <button type="submit" class="sessions-btn sessions-btn--quiet">{{ __('sessions::sessions.secure.sign_out_all', ['count' => $others]) }}</button>
                    </form>
                @endif
            </div>
            <p class="sessions-note">{{ __('sessions::sessions.secure.if_you') }}</p>
        @else
            <div class="sessions-actions">
                @if (! $signedIn && \Illuminate\Support\Facades\Route::has('password.request'))
                    <a class="sessions-btn" href="{{ route('password.request') }}">{{ __('sessions::sessions.secure.change_password') }}</a>
                @elseif ($signedIn && \Illuminate\Support\Facades\Route::has('sessions.index'))
                    <a class="sessions-btn" href="{{ route('sessions.index') }}">{{ __('sessions::sessions.secure.review') }}</a>
                @endif
            </div>
        @endif
    </main>
</div>
@endsection
