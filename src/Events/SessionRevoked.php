<?php

declare(strict_types=1);

namespace Ruvelo\Sessions\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Ruvelo\Sessions\Models\AuthSession;

/**
 * A session was signed out from elsewhere: from the sessions page, the
 * email's link, a password reset or Sessions::revoke(). Its browser is
 * signed out on its next request. $session->end_reason says why.
 */
final class SessionRevoked
{
    use Dispatchable;

    public function __construct(public readonly AuthSession $session) {}
}
