<?php

declare(strict_types=1);

namespace Ruvelo\Sessions\Http\Controllers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Ruvelo\Sessions\Models\AuthSession;
use Ruvelo\Sessions\Sessions;
use Symfony\Component\HttpFoundation\Response;

/**
 * Where the new-device email's link leads. The signed URL is the only key:
 * it names one session, and lets whoever holds it sign that session (or
 * every session of that account) out.
 */
final class SecureAccountController extends Controller
{
    public function show(Request $request, string $session): Response
    {
        $found = self::session($session);
        $user = $found->user;

        return response()->view('sessions::secure', [
            'session' => $found,
            'action' => $request->fullUrl(),
            'others' => $user instanceof Model ? AuthSession::query()->ownedBy($user)->active()->count() : 0,
            'signedIn' => $request->user() !== null,
        ]);
    }

    public function update(Request $request, string $session): RedirectResponse
    {
        $found = self::session($session);
        $user = $found->user;

        if ($request->input('scope') === 'all' && $user instanceof Model) {
            $count = Sessions::revokeAll($user);
            $message = trans_choice('sessions::sessions.status.signed_out_all', $count, ['count' => $count]);
        } else {
            Sessions::revoke($found);
            $message = __('sessions::sessions.status.session_signed_out');
        }

        // Back to the same signed page, which now says it's done.
        return redirect()->to($request->fullUrl())->with('sessions.status', $message);
    }

    private static function session(string $id): AuthSession
    {
        return (is_numeric($id) ? AuthSession::query()->find((int) $id) : null) ?? abort(404);
    }
}
