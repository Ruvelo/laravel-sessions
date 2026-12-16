<?php

declare(strict_types=1);

namespace Ruvelo\Sessions\Tests\Feature;

use Illuminate\Console\Scheduling\Schedule;
use Ruvelo\Sessions\Models\AuthSession;
use Ruvelo\Sessions\Models\SignIn;
use Ruvelo\Sessions\Tests\TestCase;

final class PruneTest extends TestCase
{
    public function test_it_ends_expired_sessions_and_deletes_old_ones(): void
    {
        $user = $this->user();
        $live = $this->otherSession($user, attributes: ['last_active_at' => now()->subMinutes(100)]);
        $expired = $this->otherSession($user, attributes: ['last_active_at' => now()->subDay()]);
        $old = $this->otherSession($user, attributes: ['ended_at' => now()->subDays(91), 'end_reason' => AuthSession::SIGNED_OUT]);
        $recent = $this->otherSession($user, attributes: ['ended_at' => now()->subDays(89), 'end_reason' => AuthSession::SIGNED_OUT]);
        $this->signIn($user, password: 'wrong');
        SignIn::query()->update(['created_at' => now()->subDays(91)]);

        $this->artisan('sessions:prune')
            ->expectsOutputToContain('Ended 1 expired sessions. Deleted 1 sessions and 1 sign-ins older than 90 days.')
            ->assertSuccessful();

        $this->assertNull($live->fresh()?->ended_at, 'Within the 120-minute session lifetime.');
        $this->assertSame(AuthSession::EXPIRED, $expired->fresh()?->end_reason);
        $this->assertNull($old->fresh());
        $this->assertNotNull($recent->fresh());
        $this->assertSame(0, SignIn::query()->count());
    }

    public function test_how_long_to_keep_them(): void
    {
        $user = $this->user();
        $this->otherSession($user, attributes: ['ended_at' => now()->subDays(10), 'end_reason' => AuthSession::REVOKED]);

        $this->artisan('sessions:prune', ['--days' => 7])->assertSuccessful();
        $this->assertSame(0, AuthSession::query()->count());

        $this->artisan('sessions:prune', ['--days' => 'soon'])->assertFailed();
        $this->artisan('sessions:prune', ['--days' => 0])->assertFailed();
    }

    public function test_it_is_scheduled(): void
    {
        $events = collect($this->app->make(Schedule::class)->events())
            ->filter(fn ($event): bool => str_contains((string) $event->command, 'sessions:prune'));

        $this->assertCount(1, $events);
        $this->assertSame('15 3 * * *', $events->first()?->expression);
    }
}
