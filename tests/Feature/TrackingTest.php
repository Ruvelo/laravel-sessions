<?php

declare(strict_types=1);

namespace Ruvelo\Sessions\Tests\Feature;

use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Event;
use Ruvelo\Sessions\Events\SessionRevoked;
use Ruvelo\Sessions\Http\Middleware\TrackSessions;
use Ruvelo\Sessions\Models\AuthSession;
use Ruvelo\Sessions\Models\SignIn;
use Ruvelo\Sessions\Sessions;
use Ruvelo\Sessions\Tests\TestCase;

final class TrackingTest extends TestCase
{
    public function test_a_session_from_before_tracking_is_picked_up_quietly(): void
    {
        $user = $this->user();

        $this->actingAs($user)->get('/home')->assertOk();

        $this->assertSame(1, AuthSession::query()->count());
        $this->assertSame(0, SignIn::query()->count());
        $this->assertNotNull($this->currentSession());
    }

    public function test_guests_are_not_tracked(): void
    {
        $this->get('/login')->assertOk();

        $this->assertSame(0, AuthSession::query()->count());
    }

    public function test_activity_is_noted_at_most_once_a_minute(): void
    {
        $this->signIn($this->user());
        $first = $this->currentSession()?->last_active_at;

        $this->travel(30)->seconds();
        $this->get('/home')->assertOk();
        $this->assertEquals($first, $this->currentSession()?->last_active_at);

        $this->travel(2)->minutes();
        $this->get('/home')->assertOk();
        $this->assertTrue($this->currentSession()?->last_active_at?->greaterThan($first));
    }

    public function test_a_session_signed_out_elsewhere_is_signed_out_on_its_next_request(): void
    {
        Event::fake([SessionRevoked::class]);
        $this->signIn($this->user());
        $session = $this->currentSession();
        $this->assertNotNull($session);

        $this->assertTrue(Sessions::revoke($session));
        Event::assertDispatched(SessionRevoked::class);

        $this->get('/home')->assertRedirect('/login');
        $this->assertGuest();
        $this->assertSame('You were signed out from another device.', session('sessions.status'));
    }

    public function test_the_page_never_runs_for_a_signed_out_browser_whatever_the_middleware_order(): void
    {
        // An app whose middleware order puts `auth` before the check.
        $router = $this->app['router'];
        $router->middlewarePriority = array_values(array_diff($router->middlewarePriority, [TrackSessions::class]));

        $this->signIn($this->user());
        Sessions::revoke($this->currentSession() ?? $this->fail('No session.'));

        $this->get('/home')->assertRedirect('/login')->assertDontSee('home for');
        $this->assertGuest();
    }

    public function test_a_signed_out_browser_cannot_come_back_with_its_remember_me_cookie(): void
    {
        $user = $this->user();
        $recaller = $this->signIn($user, remember: true)->getCookie(auth()->guard()->getRecallerName())?->getValue();
        $this->assertIsString($recaller);
        $session = $this->currentSession();
        $this->assertNotNull($session);

        Sessions::revoke($session);

        // The browser's session has since expired: all it has left is the cookie.
        $this->newBrowser();
        $this->withCookie(auth()->guard()->getRecallerName(), $recaller)->get('/home')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_remember_me_still_works_for_browsers_nobody_signed_out(): void
    {
        $user = $this->user();
        $recaller = $this->signIn($user, remember: true)->getCookie(auth()->guard()->getRecallerName())?->getValue();
        $this->assertIsString($recaller);

        $this->newBrowser();
        $this->withCookie(auth()->guard()->getRecallerName(), $recaller)->get('/home')->assertOk()->assertSee('home for Maya');

        $this->assertSame(2, AuthSession::query()->count());
        $this->assertTrue(SignIn::query()->latest('id')->firstOrFail()->via_remember);
    }

    public function test_remember_me_can_be_left_alone(): void
    {
        config()->set('sessions.forget_remember_me', false);
        $user = $this->user();
        $this->signIn($user, remember: true);
        $token = $user->fresh()?->getRememberToken();

        Sessions::revoke($this->otherSession($user));

        $this->assertSame($token, $user->fresh()?->getRememberToken());
    }

    public function test_logout_other_devices_ends_their_sessions_here_too(): void
    {
        $user = $this->user();
        $this->signIn($user);
        $other = $this->otherSession($user);

        $this->post('/logout-others', ['password' => self::PASSWORD])->assertOk();

        $this->assertNotNull($other->fresh()?->ended_at);
        $this->assertTrue($this->currentSession()?->isActive());
    }

    public function test_a_password_reset_signs_every_session_out(): void
    {
        $user = $this->user();
        $this->signIn($user);
        $other = $this->otherSession($user);

        event(new PasswordReset($user));

        $this->assertSame(AuthSession::PASSWORD_RESET, $other->fresh()?->end_reason);
        $this->assertSame(AuthSession::PASSWORD_RESET, $this->currentSession()?->end_reason);
    }

    public function test_a_password_reset_can_leave_sessions_alone(): void
    {
        config()->set('sessions.on_password_reset', false);
        $user = $this->user();
        $other = $this->otherSession($user);

        event(new PasswordReset($user));

        $this->assertNull($other->fresh()?->ended_at);
    }

    public function test_sessions_unused_for_longer_than_the_session_lifetime_are_not_active(): void
    {
        config()->set('session.lifetime', 120);
        $user = $this->user();
        $stale = $this->otherSession($user, attributes: ['last_active_at' => now()->subMinutes(121)]);
        $fresh = $this->otherSession($user, attributes: ['last_active_at' => now()->subMinutes(119)]);

        $this->assertSame([$fresh->id], Sessions::for($user)->pluck('id')->all());
        $this->assertFalse($stale->isActive());
    }

    public function test_token_guards_are_not_tracked(): void
    {
        config()->set('auth.guards.api', ['driver' => 'token', 'provider' => 'users']);
        config()->set('sessions.guards', ['web', 'api']);

        $this->assertTrue(Sessions::tracks('web'));
        $this->assertFalse(Sessions::tracks('api'));
        $this->assertFalse(Sessions::tracks('admin'));
    }

    public function test_tracking_can_be_limited_to_some_routes(): void
    {
        $this->assertContains(TrackSessions::class, $this->app['router']->getMiddlewareGroups()['web']);
        $this->assertSame(TrackSessions::class, $this->app['router']->getMiddleware()['sessions.track']);
    }
}
