<?php

declare(strict_types=1);

namespace Ruvelo\Sessions\Tests\Feature;

use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Orchestra\Testbench\Attributes\DefineEnvironment;
use Ruvelo\Device\Testing\UserAgents;
use Ruvelo\Sessions\Notifications\NewSignIn;
use Ruvelo\Sessions\Tests\TestCase;

final class JsonApiTest extends TestCase
{
    public function test_it_lists_the_sessions_current_first(): void
    {
        $user = $this->user();
        $this->signIn($user);
        $this->otherSession($user, UserAgents::SAMSUNG_GALAXY, ['last_active_at' => now()]);

        $this->getJson('/api/sessions')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.current', true)
            ->assertJsonPath('data.0.device.label', 'Chrome on macOS')
            ->assertJsonPath('data.0.device.icon', 'desktop')
            ->assertJsonPath('data.1.current', false)
            ->assertJsonPath('data.1.active_now', true)
            ->assertJsonPath('data.1.device.label', 'Samsung Internet on Android')
            ->assertJsonPath('data.1.device.hardware', 'Samsung SM-S938B')
            ->assertJsonPath('data.1.ip_address', '198.51.100.7')
            ->assertJsonMissingPath('data.0.token_hash');
    }

    public function test_it_lists_the_sign_ins(): void
    {
        $user = $this->user();
        $this->signIn($user, password: 'wrong');
        $this->signIn($user);

        $this->getJson('/api/sessions/sign-ins')
            ->assertOk()
            ->assertJsonPath('data.0.succeeded', true)
            ->assertJsonPath('data.1.succeeded', false)
            ->assertJsonPath('data.1.device.label', 'Chrome on macOS');
    }

    public function test_signing_out_a_session(): void
    {
        $user = $this->user();
        $this->signIn($user);
        $other = $this->otherSession($user);
        $theirs = $this->otherSession($this->user('Theo'));

        $this->deleteJson("/api/sessions/{$other->id}")->assertOk()->assertJsonPath('message', 'Signed out of Firefox on Windows.');
        $this->deleteJson("/api/sessions/{$theirs->id}")->assertNotFound();
        $this->deleteJson('/api/sessions/'.$this->currentSession()?->id)->assertStatus(422);

        $this->assertNotNull($other->fresh()?->ended_at);
        $this->assertNull($theirs->fresh()?->ended_at);
    }

    public function test_signing_out_everywhere_else(): void
    {
        $user = $this->user();
        $this->signIn($user);
        $this->otherSession($user);

        $this->deleteJson('/api/sessions')->assertOk()->assertJsonPath('signed_out', 1);
    }

    public function test_it_asks_for_a_password_confirmation(): void
    {
        Route::middleware('web')->get('/confirm-password', fn () => 'confirm')->name('password.confirm');
        $user = $this->user();
        $this->signIn($user);

        $this->deleteJson('/api/sessions')->assertStatus(423);
    }

    #[DefineEnvironment('withoutRoutes')]
    public function test_the_routes_can_be_turned_off(): void
    {
        $this->assertFalse(Route::has('sessions.api.index'));
        $this->assertFalse(Route::has('sessions.index'));
        $this->assertFalse(Route::has('sessions.secure'));

        // The email then says what to do without a link.
        Notification::fake();
        $user = $this->user();
        $this->signIn($user);
        $this->newBrowser();
        $this->signIn($user, UserAgents::IPHONE);

        Notification::assertSentTo($user, NewSignIn::class, function (NewSignIn $notification) use ($user): bool {
            $mail = $notification->toMail($user);

            return $mail->actionUrl === null && in_array("If it wasn't, change your password now.", $mail->introLines, true);
        });
    }

    protected function withoutRoutes(Application $app): void
    {
        $app['config']->set('sessions.api.enabled', false);
        $app['config']->set('sessions.routes', false);
    }
}
