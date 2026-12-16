<?php

declare(strict_types=1);

namespace Ruvelo\Sessions\Tests\Feature;

use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Ruvelo\Device\Testing\UserAgents;
use Ruvelo\Sessions\Events\NewDeviceSignIn;
use Ruvelo\Sessions\Models\AuthSession;
use Ruvelo\Sessions\Models\SignIn;
use Ruvelo\Sessions\Notifications\NewSignIn;
use Ruvelo\Sessions\Tests\Fixtures\ExplodingNewSignIn;
use Ruvelo\Sessions\Tests\TestCase;

final class SignInTest extends TestCase
{
    private const CLAUDE_AGENT = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Claude-Agent/1.0';

    public function test_a_sign_in_starts_a_session_and_records_it(): void
    {
        $user = $this->user();

        $this->signIn($user)->assertOk()->assertCookie('known_device');

        $session = AuthSession::query()->sole();
        $this->assertSame($user->getMorphClass(), $session->user_type);
        $this->assertSame((string) $user->id, $session->user_id);
        $this->assertSame('web', $session->guard);
        $this->assertSame('Chrome on macOS', $session->deviceLabel());
        $this->assertSame('127.0.0.1', $session->ip_address);
        $this->assertTrue($session->isActive());
        $this->assertTrue($session->is($this->currentSession()));

        $signIn = SignIn::query()->sole();
        $this->assertTrue($signIn->succeeded);
        $this->assertFalse($signIn->new_device, 'The very first sign-in is not a new device.');
        $this->assertSame($session->id, $signIn->session_id);
    }

    public function test_only_a_hash_of_the_token_is_stored(): void
    {
        $this->signIn($this->user());

        $token = $this->app['session']->driver()->get('_sessions_token_web');
        $this->assertIsString($token);
        $this->assertSame(hash('sha256', $token), AuthSession::query()->sole()->token_hash);
        $this->assertArrayNotHasKey('token_hash', AuthSession::query()->sole()->toArray());
    }

    public function test_a_wrong_password_is_recorded_for_an_existing_account_only(): void
    {
        $user = $this->user();

        $this->signIn($user, password: 'wrong')->assertStatus(422);
        $this->post('/login', ['email' => 'nobody@example.com', 'password' => 'wrong'])->assertStatus(422);

        $failed = SignIn::query()->sole();
        $this->assertFalse($failed->succeeded);
        $this->assertSame((string) $user->id, $failed->user_id);
        $this->assertSame(0, AuthSession::query()->count());
    }

    public function test_signing_out_ends_the_session(): void
    {
        $this->signIn($this->user());
        $session = $this->currentSession();

        $this->post('/logout')->assertOk();

        $session?->refresh();
        $this->assertNotNull($session?->ended_at);
        $this->assertSame(AuthSession::SIGNED_OUT, $session?->end_reason);
    }

    public function test_a_sign_in_from_a_new_device_sends_an_email(): void
    {
        Notification::fake();
        Event::fake([NewDeviceSignIn::class]);
        $user = $this->user();

        $this->signIn($user, UserAgents::CHROME_MAC);
        Notification::assertNothingSent();

        $this->newBrowser();
        $this->signIn($user, UserAgents::IPHONE)->assertOk();

        $this->assertTrue(SignIn::query()->latest('id')->firstOrFail()->new_device);
        Event::assertDispatched(NewDeviceSignIn::class, fn (NewDeviceSignIn $event): bool => $event->user->is($user));
        Notification::assertSentTo($user, NewSignIn::class, function (NewSignIn $notification) use ($user): bool {
            $mail = $notification->toMail($user);

            return $mail->subject === 'New sign-in to Halyard'
                && in_array('**Device:** Safari on iPhone', $mail->introLines, true)
                && in_array('**Where:** IP 127.0.0.1', $mail->introLines, true)
                && $mail->actionText === 'Sign that session out'
                && str_contains((string) $mail->actionUrl, 'signature=');
        });
    }

    public function test_a_known_device_sends_nothing(): void
    {
        Notification::fake();
        $user = $this->user();

        $device = $this->signIn($user)->getCookie('known_device')?->getValue();
        $this->assertIsString($device);

        // The same browser, after its session ended: only the cookie is left.
        $this->newBrowser();
        $this->withCookie('known_device', $device)->signIn($user, UserAgents::CHROME_MAC)->assertOk();

        Notification::assertNothingSent();
        $this->assertFalse(SignIn::query()->latest('id')->firstOrFail()->new_device);
    }

    public function test_a_browser_someone_else_used_is_new_to_you(): void
    {
        Notification::fake();
        $maya = $this->user('Maya');
        $theo = $this->user('Theo');

        $this->signIn($maya, UserAgents::FIREFOX_WINDOWS);
        $this->newBrowser();

        $theosBrowser = $this->signIn($theo)->getCookie('known_device')?->getValue();
        $this->assertIsString($theosBrowser);
        $this->post('/logout');

        $this->newBrowser();
        $this->withCookie('known_device', $theosBrowser)->signIn($maya)->assertOk();

        Notification::assertSentTo($maya, NewSignIn::class);
        Notification::assertNotSentTo($theo, NewSignIn::class);
    }

    public function test_an_ai_agent_sign_in_says_so(): void
    {
        Notification::fake();
        $user = $this->user();

        $this->signIn($user);
        $this->newBrowser();
        $this->signIn($user, self::CLAUDE_AGENT);

        $this->assertSame('AI agent: Claude-Agent', $this->currentSession()?->automation());
        Notification::assertSentTo($user, NewSignIn::class, function (NewSignIn $notification) use ($user): bool {
            return in_array('This sign-in came through an AI agent (Claude\-Agent): a browser an AI assistant drives for someone.', $notification->toMail($user)->introLines, true);
        });
    }

    public function test_emails_can_be_turned_off(): void
    {
        Notification::fake();
        Event::fake([NewDeviceSignIn::class]);
        config()->set('sessions.alerts.enabled', false);
        $user = $this->user();

        $this->signIn($user);
        $this->newBrowser();
        $this->signIn($user, UserAgents::IPHONE);

        Notification::assertNothingSent();
        Event::assertDispatched(NewDeviceSignIn::class);
    }

    public function test_the_email_can_go_through_a_queue(): void
    {
        Queue::fake();
        config()->set('sessions.alerts.queue', 'security');
        $user = $this->user();

        $this->signIn($user);
        $this->newBrowser();
        $this->signIn($user, UserAgents::IPHONE);

        Queue::assertPushedOn('security', SendQueuedNotifications::class);
    }

    public function test_a_failing_mailer_does_not_stop_the_sign_in(): void
    {
        Exceptions::fake();
        config()->set('sessions.alerts.notification', ExplodingNewSignIn::class);
        $user = $this->user();

        $this->signIn($user);
        $this->newBrowser();
        $this->signIn($user, UserAgents::IPHONE)->assertOk()->assertSee('signed in');

        Exceptions::assertReported(fn (\RuntimeException $e): bool => $e->getMessage() === 'The mail server is down.');
        $this->assertNotNull($this->currentSession());
    }

    public function test_the_email_can_also_land_in_an_in_app_inbox(): void
    {
        $user = $this->user();
        $this->signIn($user, UserAgents::IPHONE);
        $session = $this->currentSession();
        $this->assertNotNull($session);

        $data = (new NewSignIn($session, SignIn::query()->sole()))->toArray($user);

        $this->assertSame('New sign-in: Safari on iPhone', $data['title']);
        $this->assertStringContainsString('IP 127.0.0.1', $data['body']);
        $this->assertSame(route('sessions.index'), $data['url']);
    }

    public function test_header_values_cannot_inject_markdown_into_the_email(): void
    {
        $user = $this->user();
        $this->signIn($user);
        $signIn = SignIn::query()->sole();
        $signIn->location = '[Click here](https://evil.example) *now*';

        $lines = (new NewSignIn($this->currentSession() ?? new AuthSession, $signIn))->toMail($user)->introLines;

        $this->assertContains('**Where:** \[Click here\]\(https://evil.example\) \*now\*, IP 127.0.0.1', $lines);
    }

    public function test_signing_in_twice_in_one_session_keeps_one_session(): void
    {
        $user = $this->user();

        $this->signIn($user);
        $this->signIn($user);

        $this->assertSame(1, AuthSession::query()->count());
    }
}
