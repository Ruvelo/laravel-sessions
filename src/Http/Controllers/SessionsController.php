<?php

declare(strict_types=1);

namespace Ruvelo\Sessions\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Ruvelo\Sessions\Sessions;
use Symfony\Component\HttpFoundation\Response;

final class SessionsController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $this->person($request);

        return response()->view('sessions::index', [
            'sessions' => Sessions::for($user, $request),
            'signIns' => Sessions::signIns($user),
        ]);
    }

    public function destroy(Request $request, string $session): RedirectResponse
    {
        $found = $this->owned($request, $session);

        if ($found->isCurrent($request)) {
            return self::back()->with('sessions.status', "That's the browser you're using: sign out of it as usual.");
        }

        Sessions::revoke($found);

        return self::back()->with('sessions.status', __('sessions::sessions.status.signed_out_of', ['device' => $found->deviceLabel()]));
    }

    public function destroyOthers(Request $request): RedirectResponse
    {
        $count = Sessions::revokeOthers($this->person($request), $request);

        return self::back()->with('sessions.status', self::signedOutOthers($count));
    }

    /** Back to the page the form was on: the sessions page, or one embedding <x-sessions::list />. */
    private static function back(): RedirectResponse
    {
        return redirect()->to(url()->previous(route('sessions.index')));
    }
}
