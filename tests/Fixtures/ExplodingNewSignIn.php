<?php

declare(strict_types=1);

namespace Ruvelo\Sessions\Tests\Fixtures;

use Illuminate\Notifications\Messages\MailMessage;
use RuntimeException;
use Ruvelo\Sessions\Notifications\NewSignIn;

class ExplodingNewSignIn extends NewSignIn
{
    public function toMail(object $notifiable): MailMessage
    {
        throw new RuntimeException('The mail server is down.');
    }
}
