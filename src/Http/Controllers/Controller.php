<?php

declare(strict_types=1);

namespace Ruvelo\Sessions\Http\Controllers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;
use Ruvelo\Sessions\Models\AuthSession;
use Ruvelo\Sessions\Sessions;

abstract class Controller extends BaseController
{
    /** The signed-in person. EnsureSignedIn guarantees one. */
    protected function person(Request $request): Model
    {
        $user = $request->user();
        abort_unless($user instanceof Model, 403);

        return $user;
    }

    /**
     * One of the signed-in person's active sessions. Anyone else's is a 404,
     * never a 403: we don't confirm it exists.
     */
    protected function owned(Request $request, string $id): AuthSession
    {
        return Sessions::find($this->person($request), $id) ?? abort(404);
    }

    protected static function signedOutOthers(int $count): string
    {
        return match ($count) {
            0 => 'There were no other sessions to sign out.',
            1 => 'Signed out of 1 other session.',
            default => "Signed out of {$count} other sessions.",
        };
    }
}
