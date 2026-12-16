@extends($sessionsLayout)

@section('title', 'Secure your account')

@section($sessionsSection)
@include('sessions::partials.styles')
<div class="sessions-page">
    <main class="sessions-main sessions-main--narrow">
        @include('sessions::partials.flash')

        @php($label = $session->deviceLabel())
        @php($automation = $session->automation())

        @if ($session->ended_at === null)
            <div class="sessions-head">
                <h1>Was this you?</h1>
                <p class="sessions-sub">This session started on a device that hadn't signed in to your account before.</p>
            </div>
        @else
            <div class="sessions-head">
                <h1>That session is signed out</h1>
                <p class="sessions-sub">It can't use your account any more. If it wasn't you, change your password now: whoever signed in knew it.</p>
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
                        <span>IP {{ $session->ip_address }}</span>
                    @endif
                    <span>@include('sessions::partials.time', ['at' => $session->created_at, 'prefix' => 'Signed in '])</span>
                </p>
            </div>
        </div>

        @if ($session->ended_at === null)
            <div class="sessions-actions">
                <form method="post" action="{{ $action }}">
                    @csrf
                    <button type="submit" class="sessions-btn sessions-btn--danger">Sign out that session</button>
                </form>
                @if ($others > 1)
                    <form method="post" action="{{ $action }}">
                        @csrf
                        <input type="hidden" name="scope" value="all">
                        <button type="submit" class="sessions-btn sessions-btn--quiet">Sign out all {{ $others }} sessions</button>
                    </form>
                @endif
            </div>
            <p class="sessions-note">If it was you, close this page: nothing changes until you press a button.</p>
        @else
            <div class="sessions-actions">
                @if (! $signedIn && \Illuminate\Support\Facades\Route::has('password.request'))
                    <a class="sessions-btn" href="{{ route('password.request') }}">Change your password</a>
                @elseif ($signedIn && \Illuminate\Support\Facades\Route::has('sessions.index'))
                    <a class="sessions-btn" href="{{ route('sessions.index') }}">Review your sessions</a>
                @endif
            </div>
        @endif
    </main>
</div>
@endsection
