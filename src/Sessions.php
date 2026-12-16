<?php

declare(strict_types=1);

namespace Ruvelo\Sessions;

use Closure;
use Illuminate\Auth\SessionGuard;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Ruvelo\Sessions\Events\SessionRevoked;
use Ruvelo\Sessions\Location\HeaderLocation;
use Ruvelo\Sessions\Location\LocationResolver;
use Ruvelo\Sessions\Models\AuthSession;
use Ruvelo\Sessions\Models\SignIn;

/**
 * Where people are signed in: read their sessions and sign-ins, and sign
 * sessions out.
 */
final class Sessions
{
    /** @var (Closure(Request): ?string)|null */
    private static ?Closure $locateUsing = null;

    /**
     * Someone's active sessions: the current browser first, then the most
     * recently used.
     *
     * @return Collection<int, AuthSession>
     */
    public static function for(Model $user, ?Request $request = null): Collection
    {
        $current = self::currentId($request);

        return AuthSession::query()->ownedBy($user)->active()
            ->orderByDesc('last_active_at')->orderByDesc('id')
            ->get()
            ->sortBy(fn (AuthSession $session): int => $session->getKey() === $current ? 0 : 1)
            ->values();
    }

    /**
     * Someone's latest sign-ins and failed passwords, newest first.
     *
     * @return Collection<int, SignIn>
     */
    public static function signIns(Model $user, ?int $limit = null): Collection
    {
        return SignIn::query()->ownedBy($user)
            ->orderByDesc('created_at')->orderByDesc('id')
            ->limit($limit ?? max(1, (int) config('sessions.history', 20)))
            ->get();
    }

    /** One of this person's active sessions, or null (also when it's someone else's). */
    public static function find(Model $user, int|string $id): ?AuthSession
    {
        if (! is_numeric($id)) {
            return null;
        }

        return AuthSession::query()->ownedBy($user)->active()->whereKey((int) $id)->first();
    }

    /** The session of the browser making this request, on the first tracked guard it's signed in to. */
    public static function current(?Request $request = null, ?string $guard = null): ?AuthSession
    {
        $request ??= request();

        if (! $request->hasSession()) {
            return null;
        }

        foreach ($guard !== null ? [$guard] : self::guards() as $name) {
            $token = $request->session()->get(self::sessionKey($name));

            if (is_string($token) && $token !== '') {
                $session = AuthSession::query()->where('token_hash', self::hash($token))->first();

                if ($session !== null) {
                    return $session;
                }
            }
        }

        return null;
    }

    /**
     * The id of the current browser's session, looked up once per request
     * (by token, so signing in or out within the request is seen).
     */
    public static function currentId(?Request $request = null): ?int
    {
        $request ??= request();

        if (! $request->hasSession()) {
            return null;
        }

        foreach (self::guards() as $name) {
            $token = $request->session()->get(self::sessionKey($name));

            if (! is_string($token) || $token === '') {
                continue;
            }

            $hash = self::hash($token);
            $key = 'sessions.current.'.$hash;

            if (! $request->attributes->has($key)) {
                $id = AuthSession::query()->where('token_hash', $hash)->value('id');
                $request->attributes->set($key, is_numeric($id) ? (int) $id : null);
            }

            $id = $request->attributes->get($key);

            if (is_int($id)) {
                return $id;
            }
        }

        return null;
    }

    /**
     * Sign a session out. Its browser is signed out on its next request,
     * whatever the session driver. With `forget_remember_me` on (the
     * default), every "Remember me" cookie of that person stops working
     * too, so the browser can't sign back in with one.
     */
    public static function revoke(AuthSession $session, string $reason = AuthSession::REVOKED): bool
    {
        if ($session->ended_at !== null) {
            return false;
        }

        $session->forceFill(['ended_at' => now(), 'end_reason' => $reason])->save();

        if (config('sessions.forget_remember_me', true)) {
            self::forgetRememberMe($session);
        }

        event(new SessionRevoked($session));

        return true;
    }

    /**
     * Sign out every session of this person but the current browser's.
     *
     * @return int How many were signed out
     */
    public static function revokeOthers(Model $user, ?Request $request = null): int
    {
        return self::revokeWhere($user, AuthSession::REVOKED, self::currentId($request));
    }

    /**
     * Sign out every session of this person.
     *
     * @return int How many were signed out
     */
    public static function revokeAll(Model $user, string $reason = AuthSession::REVOKED): int
    {
        return self::revokeWhere($user, $reason, null);
    }

    /**
     * Where the request comes from, such as "Lyon, France", when location
     * is set up (sessions.location, or resolveLocationUsing()).
     */
    public static function location(Request $request): ?string
    {
        if (self::$locateUsing !== null) {
            return self::limit((self::$locateUsing)($request));
        }

        $setting = config('sessions.location');

        if (! is_string($setting) || $setting === '') {
            return null;
        }

        $resolver = match (true) {
            isset(HeaderLocation::PRESETS[$setting]) => new HeaderLocation($setting),
            is_a($setting, LocationResolver::class, true) => app($setting),
            default => null,
        };

        return $resolver instanceof LocationResolver ? self::limit($resolver->locate($request)) : null;
    }

    /**
     * Use your own lookup for locations, such as a GeoIP database. Return
     * null when you can't tell. Pass null to go back to the config.
     *
     * @param  (callable(Request): ?string)|null  $resolver
     */
    public static function resolveLocationUsing(?callable $resolver): void
    {
        self::$locateUsing = $resolver === null ? null : Closure::fromCallable($resolver);
    }

    /** @return list<string> The tracked session guards */
    public static function guards(): array
    {
        $guards = config('sessions.guards', ['web']);

        return array_values(array_filter(is_array($guards) ? $guards : [$guards], fn (mixed $guard): bool => is_string($guard) && $guard !== ''));
    }

    /** A tracked guard, with a browser session behind it. */
    public static function tracks(string $guard): bool
    {
        return in_array($guard, self::guards(), true) && Auth::guard($guard) instanceof SessionGuard;
    }

    /** Sessions unused since before this have expired with the session itself. */
    public static function expiredBefore(): Carbon
    {
        return now()->subMinutes(max(1, (int) config('session.lifetime', 120)));
    }

    public static function table(string $name): string
    {
        return (string) config('sessions.table_prefix', 'auth_').$name;
    }

    public static function connection(): ?string
    {
        $connection = config('sessions.connection');

        return is_string($connection) && $connection !== '' ? $connection : null;
    }

    /** @internal Where the browser's token is kept in its session. */
    public static function sessionKey(string $guard): string
    {
        return '_sessions_token_'.$guard;
    }

    /** @internal */
    public static function hash(string $value): string
    {
        return hash('sha256', $value);
    }

    /** @internal For tests. */
    public static function flush(): void
    {
        self::$locateUsing = null;
    }

    private static function revokeWhere(Model $user, string $reason, int|string|null $except): int
    {
        $sessions = AuthSession::query()->ownedBy($user)->whereNull('ended_at')
            ->when($except !== null, fn ($query) => $query->whereKeyNot($except))
            ->get();

        foreach ($sessions as $session) {
            $session->forceFill(['ended_at' => now(), 'end_reason' => $reason])->save();
            event(new SessionRevoked($session));
        }

        if ($sessions->isNotEmpty() && config('sessions.forget_remember_me', true)) {
            self::forgetRememberMe($sessions->first());
        }

        return $sessions->count();
    }

    /**
     * Laravel keeps one remember token per user, in every "Remember me"
     * cookie: changing it is the only way to stop a signed-out browser
     * coming back with its cookie.
     */
    private static function forgetRememberMe(AuthSession $session): void
    {
        $user = $session->user;
        $guard = Auth::guard($session->guard);

        if (! $user instanceof Authenticatable || ! $guard instanceof SessionGuard || $user->getRememberTokenName() === '' || empty($user->getRememberToken())) {
            return;
        }

        $token = Str::random(60);
        $user->setRememberToken($token);
        $guard->getProvider()->updateRememberToken($user, $token);
    }

    private static function limit(?string $location): ?string
    {
        $location = $location === null ? '' : trim($location);

        return $location === '' ? null : mb_substr($location, 0, 255);
    }
}
