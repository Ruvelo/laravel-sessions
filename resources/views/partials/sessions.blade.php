{{-- The signed-in person's active sessions. Expects $sessions; $heading (default true). --}}
@php($canSignOut = \Illuminate\Support\Facades\Route::has('sessions.destroy'))
<section class="sessions-block" aria-labelledby="sessions-active-title">
    <div class="sessions-block-head">
        <h2 id="sessions-active-title" @if (! ($heading ?? true)) class="sessions-sr" @endif>{{ __('sessions::sessions.active.heading') }}</h2>
        @if ($canSignOut && $sessions->count() > 1)
            <form method="post" action="{{ route('sessions.destroy-others') }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="sessions-btn sessions-btn--quiet">{{ __('sessions::sessions.active.sign_out_others') }}</button>
            </form>
        @endif
    </div>

    @if ($sessions->isEmpty())
        <p class="sessions-empty">{{ __('sessions::sessions.active.empty') }}</p>
    @else
        <ul class="sessions-list">
            @foreach ($sessions as $session)
                @php($current = $session->isCurrent())
                @php($automation = $session->automation())
                @php($hardware = \Ruvelo\Sessions\Support\DeviceLabel::hardware($session->deviceInfo()))
                <li class="sessions-item @if ($current) sessions-item--current @endif">
                    <span class="sessions-device">@include('sessions::partials.icon', ['type' => $session->deviceIcon()])</span>
                    <div class="sessions-body">
                        <p class="sessions-title">
                            <span>{{ $session->deviceLabel() }}</span>
                            @if ($current)
                                <span class="sessions-chip sessions-chip--accent">{{ __('sessions::sessions.active.this_device') }}</span>
                            @endif
                            @if ($automation !== null)
                                <span class="sessions-chip sessions-chip--warn">{{ $automation }}</span>
                            @endif
                        </p>
                        <p class="sessions-meta">
                            @if ($hardware !== null)
                                <span>{{ $hardware }}</span>
                            @endif
                            @if ($session->location)<span>{{ $session->location }}</span>@endif
                            @if ($session->ip_address !== null)
                                <span>{{ __('sessions::sessions.ip', ['ip' => $session->ip_address]) }}</span>
                            @endif
                            @if ($session->isActiveNow())
                                <span>{{ __('sessions::sessions.active.active_now') }}</span>
                            @elseif ($session->last_active_at !== null)
                                <span>@include('sessions::partials.time', ['at' => $session->last_active_at, 'label' => 'sessions::sessions.active.active_ago'])</span>
                            @endif
                            <span>@include('sessions::partials.time', ['at' => $session->created_at, 'label' => 'sessions::sessions.active.signed_in_ago'])</span>
                        </p>
                    </div>
                    @if ($canSignOut && ! $current)
                        <form method="post" action="{{ route('sessions.destroy', $session->id) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="sessions-btn sessions-btn--quiet sessions-btn--small" aria-label="{{ __('sessions::sessions.active.sign_out_of', ['device' => $session->deviceLabel()]) }}">{{ __('sessions::sessions.active.sign_out') }}</button>
                        </form>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
</section>
