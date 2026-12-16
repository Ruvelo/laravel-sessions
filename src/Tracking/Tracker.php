<?php

declare(strict_types=1);

namespace Ruvelo\Sessions\Tracking;

use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\OtherDeviceLogout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\SessionGuard;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Ruvelo\Device\Device;
use Ruvelo\Sessions\Events\NewDeviceSignIn;
use Ruvelo\Sessions\Models\AuthSession;
use Ruvelo\Sessions\Models\SignIn;
use Ruvelo\Sessions\Notifications\NewSignIn;
use Ruvelo\Sessions\Sessions;
use Throwable;

/**
 * Turns Laravel's auth events into sessions and sign-ins.
 *
 * @internal
 */
final class Tracker
{
    /** The known-device cookie lasts as long as browsers allow (400 days). */
    private const DEVICE_COOKIE_MINUTES = 60 * 24 * 400;

    public function signedIn(Login $event): void
    {
        $request = self::request();

        if ($request === null || ! $event->user instanceof Model || ! Sessions::tracks($event->guard)) {
            return;
        }

        $user = $event->user;
        $existing = Sessions::current($request, $event->guard);

        // Signed in twice in one session (a login() after a login()): one session.
        if ($existing !== null && $existing->isActive() && $existing->belongsToUser($user)) {
            return;
        }

        $guard = Auth::guard($event->guard);
        $viaRemember = $guard instanceof SessionGuard && $guard->viaRemember();
        $deviceHash = $this->knownDeviceHash($request);

        $succeeded = SignIn::query()->ownedBy($user)->where('succeeded', true);
        $isFirst = ! (clone $succeeded)->exists();
        $isKnown = $deviceHash !== null && (clone $succeeded)->where('device_hash', $deviceHash)->exists();

        $deviceHash = $this->rememberDevice($request);
        $snapshot = $this->snapshot($request);
        $session = $this->start($request, $event->guard, $user, $snapshot, $deviceHash, (bool) $event->remember || $viaRemember);

        $signIn = SignIn::query()->create([
            'user_type' => $user->getMorphClass(),
            'user_id' => (string) $user->getKey(),
            'guard' => $event->guard,
            'session_id' => $session->getKey(),
            'succeeded' => true,
            'new_device' => ! $isFirst && ! $isKnown,
            'via_remember' => $viaRemember,
            'device_hash' => $deviceHash,
            ...$snapshot,
        ]);

        if ($signIn->new_device) {
            event(new NewDeviceSignIn($user, $session, $signIn));
            $this->alert($user, $session, $signIn);
        }
    }

    /** A wrong password for an account that exists. */
    public function failed(Failed $event): void
    {
        $request = self::request();

        if ($request === null || ! $event->user instanceof Model || ! Sessions::tracks($event->guard)) {
            return;
        }

        SignIn::query()->create([
            'user_type' => $event->user->getMorphClass(),
            'user_id' => (string) $event->user->getKey(),
            'guard' => $event->guard,
            'succeeded' => false,
            'device_hash' => $this->knownDeviceHash($request),
            ...$this->snapshot($request),
        ]);
    }

    public function signedOut(Logout $event): void
    {
        $request = self::request();

        if ($request === null || ! Sessions::tracks($event->guard)) {
            return;
        }

        $session = Sessions::current($request, $event->guard);

        if ($session !== null && $session->ended_at === null) {
            $session->forceFill(['ended_at' => now(), 'end_reason' => AuthSession::SIGNED_OUT])->save();
        }

        $request->session()->forget(Sessions::sessionKey($event->guard));
    }

    /** Auth::logoutOtherDevices(): end the other sessions here too. */
    public function otherDevicesSignedOut(OtherDeviceLogout $event): void
    {
        if ($event->user instanceof Model && Sessions::tracks($event->guard)) {
            Sessions::revokeOthers($event->user, self::request());
        }
    }

    public function passwordReset(PasswordReset $event): void
    {
        if ($event->user instanceof Model && config('sessions.on_password_reset', true)) {
            Sessions::revokeAll($event->user, AuthSession::PASSWORD_RESET);
        }
    }

    /**
     * A browser signed in before tracking began (or before the package was
     * installed): track it from now on, without a sign-in or an email.
     */
    public function adopt(Request $request, string $guard, Model $user): AuthSession
    {
        return $this->start($request, $guard, $user, $this->snapshot($request), $this->knownDeviceHash($request), false);
    }

    /**
     * @param  array<string, mixed>  $snapshot
     */
    private function start(Request $request, string $guard, Model $user, array $snapshot, ?string $deviceHash, bool $remembered): AuthSession
    {
        $token = Str::random(40);

        $session = AuthSession::query()->create([
            'user_type' => $user->getMorphClass(),
            'user_id' => (string) $user->getKey(),
            'guard' => $guard,
            'token_hash' => Sessions::hash($token),
            'device_hash' => $deviceHash,
            'remembered' => $remembered,
            'last_active_at' => now(),
            ...$snapshot,
        ]);

        $request->session()->put(Sessions::sessionKey($guard), $token);

        return $session;
    }

    /** @return array{device: array<string, mixed>, user_agent: string|null, ip_address: string|null, location: string|null} */
    private function snapshot(Request $request): array
    {
        $device = Device::fromRequest($request)->toArray();
        unset($device['user_agent'], $device['languages']);

        $userAgent = mb_substr((string) $request->userAgent(), 0, 1000);

        return [
            'device' => $device,
            'user_agent' => $userAgent === '' ? null : $userAgent,
            'ip_address' => $request->ip(),
            'location' => Sessions::location($request),
        ];
    }

    /** The hash of the browser's known-device cookie, if it has a valid one. */
    private function knownDeviceHash(Request $request): ?string
    {
        $id = $request->cookie(self::deviceCookie());

        return is_string($id) && preg_match('/^[A-Za-z0-9]{40}$/', $id) ? Sessions::hash($id) : null;
    }

    /** Give the browser a known-device cookie (keeping the one it has), and renew it. */
    private function rememberDevice(Request $request): string
    {
        $id = $request->cookie(self::deviceCookie());
        $id = is_string($id) && preg_match('/^[A-Za-z0-9]{40}$/', $id) ? $id : Str::random(40);

        Cookie::queue(self::deviceCookie(), $id, self::DEVICE_COOKIE_MINUTES);

        return Sessions::hash($id);
    }

    private function alert(Model $user, AuthSession $session, SignIn $signIn): void
    {
        if (! config('sessions.alerts.enabled', true) || ! method_exists($user, 'notify')) {
            return;
        }

        $class = config('sessions.alerts.notification', NewSignIn::class);
        $class = is_string($class) && is_a($class, NewSignIn::class, true) ? $class : NewSignIn::class;
        $notification = new $class($session, $signIn);
        $queue = config('sessions.alerts.queue');

        // A mail server that's down mustn't stop anyone signing in.
        try {
            if ($queue === null || $queue === false) {
                Notification::sendNow($user, $notification);

                return;
            }

            if (is_string($queue) && $queue !== '') {
                $notification->onQueue($queue);
            }

            Notification::send($user, $notification);
        } catch (Throwable $e) {
            report($e);
        }
    }

    private static function deviceCookie(): string
    {
        $name = config('sessions.device_cookie', 'known_device');

        return is_string($name) && $name !== '' ? $name : 'known_device';
    }

    private static function request(): ?Request
    {
        $request = app()->bound('request') ? app('request') : null;

        return $request instanceof Request && $request->hasSession() ? $request : null;
    }
}
