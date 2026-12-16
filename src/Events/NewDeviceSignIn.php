<?php

declare(strict_types=1);

namespace Ruvelo\Sessions\Events;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Ruvelo\Sessions\Models\AuthSession;
use Ruvelo\Sessions\Models\SignIn;

/**
 * Someone signed in from a browser that hadn't signed in to their account
 * before. Sent before the email, and also when emails are off.
 */
final class NewDeviceSignIn
{
    use Dispatchable;

    public function __construct(
        public readonly Model $user,
        public readonly AuthSession $session,
        public readonly SignIn $signIn,
    ) {}
}
