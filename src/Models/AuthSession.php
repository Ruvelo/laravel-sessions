<?php

declare(strict_types=1);

namespace Ruvelo\Sessions\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Ruvelo\Sessions\Models\Concerns\DescribesDevice;
use Ruvelo\Sessions\Sessions;

/**
 * A signed-in browser. Active until it signs out, is signed out from
 * elsewhere, or goes unused for longer than the session lifetime.
 *
 * @property int $id
 * @property string $token_hash
 * @property string|null $device_hash
 * @property bool $remembered
 * @property Carbon|null $last_active_at
 * @property Carbon|null $ended_at
 * @property string|null $end_reason
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class AuthSession extends Model
{
    use DescribesDevice;

    public const SIGNED_OUT = 'signed_out';

    public const REVOKED = 'revoked';

    public const PASSWORD_RESET = 'password_reset';

    public const EXPIRED = 'expired';

    protected $guarded = [];

    protected $hidden = ['token_hash', 'device_hash'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'device' => 'array',
            'remembered' => 'boolean',
            'last_active_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    public function getTable(): string
    {
        return Sessions::table('sessions');
    }

    /**
     * Not ended, and used within the session lifetime.
     *
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->whereNull('ended_at')->where(function (Builder $query): void {
            $query->whereNull('last_active_at')->orWhere('last_active_at', '>=', Sessions::expiredBefore());
        });
    }

    /**
     * Belonging to this person.
     *
     * @param  Builder<self>  $query
     */
    public function scopeOwnedBy(Builder $query, Model $user): void
    {
        $query->where('user_type', $user->getMorphClass())->where('user_id', (string) $user->getKey());
    }

    public function isActive(): bool
    {
        return $this->ended_at === null
            && ($this->last_active_at === null || $this->last_active_at->greaterThanOrEqualTo(Sessions::expiredBefore()));
    }

    /** The browser making this request. */
    public function isCurrent(?Request $request = null): bool
    {
        return Sessions::currentId($request) === $this->getKey();
    }

    /** Used in the last five minutes, or this very browser. */
    public function isActiveNow(?Request $request = null): bool
    {
        return $this->isCurrent($request) || ($this->last_active_at !== null && $this->last_active_at->greaterThanOrEqualTo(now()->subMinutes(5)));
    }

    public function belongsToUser(Model $user): bool
    {
        return $this->user_type === $user->getMorphClass() && $this->user_id === (string) $user->getKey();
    }
}
