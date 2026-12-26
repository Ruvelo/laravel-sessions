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
            ->subject(__('sessions::sessions.mail.subject', ['app' => $app]))
            ->greeting(__('sessions::sessions.mail.greeting'))
            ->line(__('sessions::sessions.mail.intro', ['app' => $app]));

        // The keys stay English (a subclass may add its own); the labels are translated.
        $labels = [
            'Device' => __('sessions::sessions.mail.device'),
            'Where' => __('sessions::sessions.mail.where'),
            'When' => __('sessions::sessions.mail.when'),
        ];

        foreach ($this->details() as $label => $value) {
            $mail->line('**'.($labels[$label] ?? $label).':** '.self::escape($value));
        }

        $device = $this->signIn->deviceInfo();

        if ($device->isBot) {
            $name = self::escape($device->botName ?? __('sessions::sessions.device.unknown_bot'));
            $mail->line(__($device->botCategory === BotCategory::AiAssistant ? 'sessions::sessions.mail.ai_agent' : 'sessions::sessions.mail.program', ['name' => $name]));
        }

        $mail->line(__('sessions::sessions.mail.was_you'));

        $url = $this->secureUrl();

        return $url === null
            ? $mail->line(__('sessions::sessions.mail.change_password'))
            : $mail->line(__('sessions::sessions.mail.sign_out_and_change'))->action(__('sessions::sessions.mail.sign_out'), $url);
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
            'title' => __('sessions::sessions.mail.title', ['device' => $details['Device']]),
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
            'When' => $this->signIn->created_at->copy()->setTimezone(is_string($timezone) ? $timezone : 'UTC')->translatedFormat('j F Y, H:i T'),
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
