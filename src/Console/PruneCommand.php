<?php

declare(strict_types=1);

namespace Ruvelo\Sessions\Console;

use Illuminate\Console\Command;
use Ruvelo\Sessions\Models\AuthSession;
use Ruvelo\Sessions\Models\SignIn;
use Ruvelo\Sessions\Sessions;

/**
 * Ends sessions that outlived the session lifetime, and deletes ended
 * sessions and sign-ins older than `keep_days`. Scheduled daily by the
 * package (sessions.prune_at).
 */
final class PruneCommand extends Command
{
    protected $signature = 'sessions:prune {--days= : Keep this many days (default: sessions.keep_days)}';

    protected $description = 'End expired sessions, and delete old sessions and sign-ins';

    public function handle(): int
    {
        $option = $this->option('days');
        $days = filter_var($option ?? config('sessions.keep_days', 90), FILTER_VALIDATE_INT);

        if ($days === false || $days < 1) {
            $this->components->error('--days must be a whole number of at least 1.');

            return self::FAILURE;
        }

        // Activity is noted once a minute or so: leave a margin, so a browser
        // that's still signed in is never ended here.
        $margin = max(0, (int) config('sessions.touch_every', 60)) + 300;
        $expired = AuthSession::query()
            ->whereNull('ended_at')
            ->where('last_active_at', '<', Sessions::expiredBefore()->subSeconds($margin))
            ->update(['ended_at' => now(), 'end_reason' => AuthSession::EXPIRED]);

        $cutoff = now()->subDays($days);
        $sessions = AuthSession::query()->where('ended_at', '<', $cutoff)->delete();
        $signIns = SignIn::query()->where('created_at', '<', $cutoff)->delete();

        $this->components->info("Ended {$expired} expired sessions. Deleted {$sessions} sessions and {$signIns} sign-ins older than {$days} days.");

        return self::SUCCESS;
    }
}
