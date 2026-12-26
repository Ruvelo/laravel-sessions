<?php

declare(strict_types=1);

namespace Ruvelo\Sessions\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

/**
 * Asks for the password before signing sessions out, through the app's own
 * `password.confirm` page (the starter kits have one), and honours a recent
 * confirmation as Laravel's RequirePassword does. Unlike it, a form posted
 * here comes back to the page it was sent from, not to the action's URL,
 * which a browser can only GET. Without that page, or with
 * `confirm_password` off, it lets the request through.
 */
final class ConfirmPassword
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('sessions.confirm_password', true) || ! Route::has('password.confirm')) {
            return $next($request);
        }

        $confirmedAt = (int) $request->session()->get('auth.password_confirmed_at', 0);

        if (time() - $confirmedAt < (int) config('auth.password_timeout', 10800)) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => __('sessions::sessions.status.password_required')], 423);
        }

        $back = $request->isMethod('GET') ? $request->fullUrl() : url()->previous(route('sessions.index'));
        redirect()->setIntendedUrl($back);

        return redirect()->route('password.confirm');
    }
}
