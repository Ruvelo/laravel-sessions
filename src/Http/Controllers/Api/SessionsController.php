<?php

declare(strict_types=1);

namespace Ruvelo\Sessions\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Ruvelo\Sessions\Http\Controllers\Controller;
use Ruvelo\Sessions\Http\Resources\SessionResource;
use Ruvelo\Sessions\Http\Resources\SignInResource;
use Ruvelo\Sessions\Sessions;

final class SessionsController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return SessionResource::collection(Sessions::for($this->person($request), $request));
    }

    public function signIns(Request $request): AnonymousResourceCollection
    {
        return SignInResource::collection(Sessions::signIns($this->person($request)));
    }

    public function destroy(Request $request, string $session): JsonResponse
    {
        $found = $this->owned($request, $session);

        if ($found->isCurrent($request)) {
            return response()->json(['message' => "That's the browser you're using: sign out of it as usual."], 422);
        }

        Sessions::revoke($found);

        return response()->json(['message' => __('sessions::sessions.status.signed_out_of', ['device' => $found->deviceLabel()])]);
    }

    public function destroyOthers(Request $request): JsonResponse
    {
        $count = Sessions::revokeOthers($this->person($request), $request);

        return response()->json(['message' => self::signedOutOthers($count), 'signed_out' => $count]);
    }
}
