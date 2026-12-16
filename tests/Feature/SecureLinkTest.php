<?php

declare(strict_types=1);

namespace Ruvelo\Sessions\Tests\Feature;

use Illuminate\Support\Facades\URL;
use Ruvelo\Device\Testing\UserAgents;
use Ruvelo\Sessions\Models\AuthSession;
use Ruvelo\Sessions\Models\SignIn;
use Ruvelo\Sessions\Notifications\NewSignIn;
use Ruvelo\Sessions\Tests\TestCase;

/**
 * The new-device email's link, opened from a phone where nobody is signed in.
 */
final class SecureLinkTest extends TestCase
{
    private AuthSession $intruder;

    private string $link;

    protected function setUp(): void
    {
        parent::setUp();

        $user = $this->user();
        $this->signIn($user);
        $this->newBrowser();
        $this->signIn($user, UserAgents::IPHONE);
        $this->intruder = $this->currentSession() ?? $this->fail('No session.');
        $this->link = (string) (new NewSignIn($this->intruder, SignIn::query()->latest('id')->firstOrFail()))->secureUrl();
        $this->newBrowser();
    }

    public function test_opening_the_link_changes_nothing(): void
    {
        // Mail scanners open links: only the button acts.
        $this->get($this->link)
            ->assertOk()
            ->assertSee('Was this you?')
            ->assertSee('Safari on iPhone')
            ->assertSee('Sign out that session')
            ->assertSee('Sign out all 2 sessions');

        $this->assertNull($this->intruder->fresh()?->ended_at);
    }

    public function test_the_button_signs_that_session_out(): void
    {
        $this->post($this->link)->assertRedirect($this->link);

        $this->assertSame(AuthSession::REVOKED, $this->intruder->fresh()?->end_reason);
        $this->assertSame(1, AuthSession::query()->active()->count(), 'The other session is left alone.');

        $this->get($this->link)->assertOk()->assertSee('That session is signed out');
    }

    public function test_it_can_sign_every_session_out(): void
    {
        $this->post($this->link, ['scope' => 'all'])->assertSessionHas('sessions.status', 'Signed out of 2 sessions.');

        $this->assertSame(0, AuthSession::query()->active()->count());
    }

    public function test_it_points_to_a_password_reset_when_the_app_has_one(): void
    {
        $this->app['router']->middleware('web')->get('/forgot-password', fn () => 'forgot')->name('password.request');
        $this->app['router']->getRoutes()->refreshNameLookups();

        $this->post($this->link);

        $this->get($this->link)->assertSee('Change your password')->assertSee(url('/forgot-password'));
    }

    public function test_a_tampered_link_is_refused(): void
    {
        $other = AuthSession::query()->whereKeyNot($this->intruder->id)->sole();
        $tampered = str_replace("/secure/{$this->intruder->id}", "/secure/{$other->id}", $this->link);

        $this->get($tampered)->assertForbidden();
        $this->post($tampered)->assertForbidden();
        $this->get(route('sessions.secure', $this->intruder->id))->assertForbidden();

        $this->assertNull($other->fresh()?->ended_at);
    }

    public function test_the_link_expires(): void
    {
        $this->travel(8)->days();

        $this->get($this->link)->assertForbidden();
    }

    public function test_a_link_to_a_session_that_is_gone(): void
    {
        $link = URL::temporarySignedRoute('sessions.secure', now()->addHour(), ['session' => 999]);

        $this->get($link)->assertNotFound();
    }
}
