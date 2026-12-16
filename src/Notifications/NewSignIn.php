<?php

declare(strict_types=1);

namespace Ruvelo\Sessions\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Ruvelo\Device\BotCategory;
use Ruvelo\Sessions\Models\AuthSession;
use Ruvelo\Sessions\Models\SignIn;

/**
 * "New sign-in to your account", with the device, place and time, and a
 * link that signs that session out. Sent straight away unless
 * sessions.alerts.queue says otherwise. Extend it to change the wording,
 * and name your class in sessions.alerts.notification.
 */
class NewSignIn extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public AuthSession $session,
        public SignIn $signIn,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        $channels = config('sessions.alerts.channels', ['mail']);

        return array_values(array_filter(is_array($channels) ? $channels : [$channels], 'is_string'));
    }

    public function toMail(object $notifiable): MailMessage
    {
        $app = (string) config('app.name');
        $mail = (new MailMessage)
            ->subject("New sign-in to {$app}")
            ->greeting('New sign-in to your account')
            ->line("There was a new sign-in to your {$app} account, on a device that hasn't signed in to it before.");

        foreach ($this->details() as $label => $value) {
            $mail->line("**{$label}:** ".self::escape($value));
        }

        $device = $this->signIn->deviceInfo();

        if ($device->isBot) {
            $name = self::escape($device->botName ?? 'unknown');
            $mail->line($device->botCategory === BotCategory::AiAssistant
                ? "This sign-in came through an AI agent ({$name}): a browser an AI assistant drives for someone."
                : "This sign-in came from a program ({$name}), not a web browser.");
        }

        $mail->line("If this was you, there's nothing to do.");

        $url = $this->secureUrl();

        return $url === null
            ? $mail->line("If it wasn't, change your password now.")
            : $mail->line("If it wasn't, sign that session out and change your password:")->action('Sign that session out', $url);
    }

    /**
     * For the database channel, in the shape Laravel Inbox shows.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $details = $this->details();

        return [
            'title' => 'New sign-in: '.$details['Device'],
            'body' => implode(' · ', array_filter([$details['Where'] ?? null, $details['When']])),
            'url' => Route::has('sessions.index') ? route('sessions.index') : null,
            'session_id' => $this->session->getKey(),
        ];
    }

    /** A signed link that works for `link_expires` minutes, signed in or not. */
    public function secureUrl(): ?string
    {
        if (! Route::has('sessions.secure')) {
            return null;
        }

        return URL::temporarySignedRoute(
            'sessions.secure',
            now()->addMinutes(max(1, (int) config('sessions.alerts.link_expires', 60 * 24 * 7))),
            ['session' => $this->session->getKey()],
        );
    }

    /** @return array<string, string> */
    protected function details(): array
    {
        $where = array_filter([$this->signIn->location, $this->signIn->ip_address === null ? null : 'IP '.$this->signIn->ip_address]);
        $timezone = config('app.timezone');

        return array_filter([
            'Device' => $this->signIn->deviceLabel(),
            'Where' => $where === [] ? null : implode(', ', $where),
            'When' => $this->signIn->created_at->copy()->setTimezone(is_string($timezone) ? $timezone : 'UTC')->format('j F Y, H:i T'),
        ], fn (?string $value): bool => $value !== null);
    }

    /**
     * Values come from request headers: keep them from being read as
     * Markdown. (The mail template escapes HTML itself.)
     */
    private static function escape(string $value): string
    {
        return (string) preg_replace('/([\\\\`*_{}\[\]()#+\-!|~])/', '\\\\$1', $value);
    }
}
