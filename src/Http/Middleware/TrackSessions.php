<?php

declare(strict_types=1);

namespace Ruvelo\Sessions\Http\Middleware;

use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\SessionGuard;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Auth;
use Ruvelo\Sessions\Models\AuthSession;
use Ruvelo\Sessions\Sessions;
use Ruvelo\Sessions\Tracking\Tracker;
use Symfony\Component\HttpFoundation\Response;

/**
 * On each signed-in request: sign the browser out if its session was
 * signed out from elsewhere, and note that it's still in use. Works with
 * every session driver, as the check is against the package's own table.
 */
final class TrackSessions
{
    public function __construct(
        private readonly Tracker $tracker,
        private readonly Router $router,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->hasSession()) {
            return $next($request);
        }

        foreach (Sessions::guards() as $name) {
            $guard = Auth::guard($name);

            if (! $guard instanceof SessionGuard) {
                continue;
            }

            // May sign in with a "Remember me" cookie, which the Login listener tracks.
            $user = $guard->user();

            if (! $user instanceof Model) {
                continue;
            }

            $session = Sessions::current($request, $name);

            if ($session !== null && $session->belongsToUser($user) && $session->ended_at !== null) {
                $this->signOut($request, $guard);

                // Normally `auth` runs after this and sees a guest. Should an
                // app's middleware order put it first, don't let the page run.
                if ($this->requiresAuthentication($request)) {
                    throw new AuthenticationException('Unauthenticated.', [$name]);
                }

                break;
            }

            if ($session === null || ! $session->belongsToUser($user)) {
                $this->tracker->adopt($request, $name, $user);

                continue;
            }

            $this->touch($request, $session);
        }

        return $next($request);
    }

    private function signOut(Request $request, SessionGuard $guard): void
    {
        $guard->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->flash('sessions.status', __('sessions::sessions.status.signed_out_elsewhere'));
    }

    private function requiresAuthentication(Request $request): bool
    {
        $route = $request->route();

        if (! $route instanceof Route) {
            return false;
        }

        foreach ($this->router->gatherRouteMiddleware($route) as $middleware) {
            $class = is_string($middleware) ? explode(':', $middleware, 2)[0] : null;

            if ($class !== null && is_a($class, AuthenticatesRequests::class, true)) {
                return true;
            }
        }

        return false;
    }

    private function touch(Request $request, AuthSession $session): void
    {
        $every = max(0, (int) config('sessions.touch_every', 60));

        if ($session->last_active_at !== null && $session->last_active_at->greaterThan(now()->subSeconds($every))) {
            return;
        }

        // A query, not save(): no model events or updated_at for a heartbeat.
        AuthSession::query()->whereKey($session->getKey())->update([
            'last_active_at' => now(),
            'ip_address' => $request->ip(),
        ]);
    }
}
