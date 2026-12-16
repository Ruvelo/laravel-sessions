{{-- The signed-in person's latest sign-ins and failed passwords. Expects $signIns. --}}
<section class="sessions-block" aria-labelledby="sessions-history-title">
    <div class="sessions-block-head">
        <h2 id="sessions-history-title">Recent sign-ins</h2>
    </div>

    @if ($signIns->isEmpty())
        <p class="sessions-empty">No sign-ins recorded yet.</p>
    @else
        <ul class="sessions-history">
            @foreach ($signIns as $signIn)
                @php($automation = $signIn->automation())
                <li class="sessions-history-item @unless ($signIn->succeeded) is-failed @endunless">
                    <span class="sessions-dot" aria-hidden="true"></span>
                    <div>
                        <p class="sessions-title">
                            <span>{{ $signIn->succeeded ? 'Signed in' : 'Wrong password' }} · {{ $signIn->deviceLabel() }}</span>
                            @if ($signIn->new_device)
                                <span class="sessions-chip sessions-chip--accent">New device</span>
                            @endif
                            @if ($automation !== null)
                                <span class="sessions-chip sessions-chip--warn">{{ $automation }}</span>
                            @endif
                        </p>
                        <p class="sessions-meta">
                            <span>@include('sessions::partials.time', ['at' => $signIn->created_at])</span>
                            @if ($signIn->location)<span>{{ $signIn->location }}</span>@endif
                            @if ($signIn->ip_address !== null)
                                <span>IP {{ $signIn->ip_address }}</span>
                            @endif
                        </p>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</section>
