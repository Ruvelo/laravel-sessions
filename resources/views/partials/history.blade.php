{{-- The signed-in person's latest sign-ins and failed passwords. Expects $signIns. --}}
<section class="sessions-block" aria-labelledby="sessions-history-title">
    <div class="sessions-block-head">
        <h2 id="sessions-history-title">{{ __('sessions::sessions.history.heading') }}</h2>
    </div>

    @if ($signIns->isEmpty())
        <p class="sessions-empty">{{ __('sessions::sessions.history.empty') }}</p>
    @else
        <ul class="sessions-history">
            @foreach ($signIns as $signIn)
                @php($automation = $signIn->automation())
                <li class="sessions-history-item @unless ($signIn->succeeded) sessions-history-item--failed @endunless">
                    <span class="sessions-dot" aria-hidden="true"></span>
                    <div>
                        <p class="sessions-title">
                            <span>{{ __($signIn->succeeded ? 'sessions::sessions.history.signed_in' : 'sessions::sessions.history.wrong_password') }} · {{ $signIn->deviceLabel() }}</span>
                            @if ($signIn->new_device)
                                <span class="sessions-chip sessions-chip--accent">{{ __('sessions::sessions.history.new_device') }}</span>
                            @endif
                            @if ($automation !== null)
                                <span class="sessions-chip sessions-chip--warn">{{ $automation }}</span>
                            @endif
                        </p>
                        <p class="sessions-meta">
                            <span>@include('sessions::partials.time', ['at' => $signIn->created_at])</span>
                            @if ($signIn->location)<span>{{ $signIn->location }}</span>@endif
                            @if ($signIn->ip_address !== null)
                                <span>{{ __('sessions::sessions.ip', ['ip' => $signIn->ip_address]) }}</span>
                            @endif
                        </p>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</section>
