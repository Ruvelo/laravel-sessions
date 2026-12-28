<?php

declare(strict_types=1);

namespace Ruvelo\Sessions\Tests\Feature;

use Illuminate\Support\Facades\Route;
use Ruvelo\Device\Testing\UserAgents;
use Ruvelo\Sessions\Models\AuthSession;
use Ruvelo\Sessions\Tests\TestCase;

final class SessionsPageTest extends TestCase
{
    public function test_guests_are_sent_to_sign_in(): void
    {
        $this->get('/settings/sessions')->assertRedirect('/login');
        $this->getJson('/api/sessions')->assertUnauthorized();
    }

    public function test_it_lists_where_you_are_signed_in_and_your_recent_sign_ins(): void
    {
        $user = $this->user();
        $this->signIn($user, password: 'wrong');
        $this->signIn($user);
        $this->otherSession($user, UserAgents::FIREFOX_WINDOWS, ['location' => 'Lyon, France']);
        $this->otherSession($this->user('Theo'), UserAgents::IPHONE);

        $this->get('/settings/sessions')
            ->assertOk()
            ->assertSeeInOrder(['Where you&#039;re signed in', 'Chrome on macOS', 'This device', 'Firefox on Windows', 'Lyon, France', 'IP 198.51.100.7', 'Sign out'], escape: false)
            ->assertSee('Sign out everywhere else')
            ->assertSeeInOrder(['Recent sign-ins', 'Signed in · Chrome on macOS', 'Wrong password · Chrome on macOS'])
            ->assertDontSee('Safari on iPhone');
    }

    public function test_signing_out_one_session(): void
    {
        $user = $this->user();
        $this->signIn($user);
        $other = $this->otherSession($user);

        $this->from('/settings/sessions')->delete("/settings/sessions/{$other->id}")
            ->assertRedirect('/settings/sessions')
            ->assertSessionHas('sessions.status', 'Signed out of Firefox on Windows.');

        $this->assertSame(AuthSession::REVOKED, $other->fresh()?->end_reason);
        $this->assertTrue($this->currentSession()?->isActive());
    }

    public function test_it_comes_back_to_the_page_the_form_was_on(): void
    {
        $user = $this->user();
        $this->signIn($user);
        $other = $this->otherSession($user);

        $this->from('/settings/security')->delete("/settings/sessions/{$other->id}")->assertRedirect('/settings/security');
    }

    public function test_someone_elses_session_is_not_found(): void
    {
        $this->signIn($this->user());
        $theirs = $this->otherSession($this->user('Theo'));

        $this->delete("/settings/sessions/{$theirs->id}")->assertNotFound();
        $this->delete('/settings/sessions/not-a-number')->assertNotFound();

        $this->assertNull($theirs->fresh()?->ended_at);
    }

    public function test_the_current_browser_is_signed_out_the_usual_way(): void
    {
        $this->signIn($this->user());
        $current = $this->currentSession();

        $this->delete("/settings/sessions/{$current?->id}")->assertSessionHas('sessions.status');

        $this->assertNull($current?->fresh()?->ended_at);
    }

    public function test_signing_out_everywhere_else(): void
    {
        $user = $this->user();
        $this->signIn($user);
        $first = $this->otherSession($user);
        $second = $this->otherSession($user, UserAgents::IPHONE);

        $this->delete('/settings/sessions')->assertSessionHas('sessions.status', 'Signed out of 2 other sessions.');

        $this->assertNotNull($first->fresh()?->ended_at);
        $this->assertNotNull($second->fresh()?->ended_at);
        $this->assertTrue($this->currentSession()?->isActive());
        $this->get('/home')->assertOk();
    }

    public function test_it_asks_for_the_password_first_when_the_app_can(): void
    {
        Route::middleware('web')->get('/confirm-password', fn () => 'confirm')->name('password.confirm');
        $user = $this->user();
        $this->signIn($user);
        $other = $this->otherSession($user);

        $this->from('/settings/sessions')->delete("/settings/sessions/{$other->id}")->assertRedirect('/confirm-password');
        $this->assertNull($other->fresh()?->ended_at);
        $this->assertSame(url('/settings/sessions'), session('url.intended'));

        $this->withSession(['auth.password_confirmed_at' => time()])->delete("/settings/sessions/{$other->id}")->assertRedirect();
        $this->assertNotNull($other->fresh()?->ended_at);
    }

    public function test_password_confirmation_can_be_turned_off(): void
    {
        config()->set('sessions.confirm_password', false);
        Route::middleware('web')->get('/confirm-password', fn () => 'confirm')->name('password.confirm');
        $user = $this->user();
        $this->signIn($user);
        $other = $this->otherSession($user);

        $this->delete("/settings/sessions/{$other->id}");

        $this->assertNotNull($other->fresh()?->ended_at);
    }

    public function test_a_config_published_before_the_layout_block_still_works(): void
    {
        $this->app['view']->addNamespace('host', __DIR__.'/../Fixtures/views');
        config()->set('sessions.layout', 'host::app');
        config()->set('sessions.section', 'main');
        $this->signIn($this->user());

        $this->get('/settings/sessions')->assertOk()->assertSeeInOrder(['<div id="host-app">', 'ruvelo-sessions--embedded', 'Chrome on macOS'], false);
    }

    public function test_the_list_drops_into_a_page_of_your_own(): void
    {
        $user = $this->user();
        $this->signIn($user);
        $this->otherSession($user);

        $html = $this->blade('<x-sessions::list history />');

        $html->assertSee('Chrome on macOS')->assertSee('Firefox on Windows')->assertSee('Recent sign-ins');
    }

    public function test_the_list_turns_dark_with_the_page_not_the_device(): void
    {
        $this->signIn($this->user());

        // The starter kits and Filament put a `dark` class on <html>. The
        // device's setting only counts on the package's own page: in an app
        // with no dark mode, the list stays light.
        $embedded = (string) $this->blade('<x-sessions::list />');
        $this->assertStringContainsString(':root.dark .sessions-page', $embedded);
        $this->assertStringContainsString(':is(body.ruvelo-sessions .sessions-page, .sessions-page.sessions-theme-system)', $embedded);
        $this->assertStringContainsString('class="sessions-page sessions-embed"', $embedded);

        $this->assertStringContainsString('class="sessions-page sessions-embed sessions-theme-system"', (string) $this->blade('<x-sessions::list theme="system" />'));
        $this->get('/settings/sessions')->assertSee('<body class="ruvelo-sessions">', false);
    }

    public function test_the_list_renders_nothing_for_guests(): void
    {
        $this->assertSame('', trim((string) $this->blade('<x-sessions::list />')));
    }
}
