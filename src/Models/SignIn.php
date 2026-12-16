<?php

declare(strict_types=1);

namespace Ruvelo\Sessions\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Ruvelo\Sessions\Models\Concerns\DescribesDevice;
use Ruvelo\Sessions\Sessions;

/**
 * A sign-in, or a failed password for an existing account.
 *
 * @property int $id
 * @property int|null $session_id
 * @property bool $succeeded
 * @property bool $new_device
 * @property bool $via_remember
 * @property string|null $device_hash
 * @property Carbon $created_at
 */
class SignIn extends Model
{
    use DescribesDevice;

    public const UPDATED_AT = null;

    protected $guarded = [];

    protected $hidden = ['device_hash'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'device' => 'array',
            'succeeded' => 'boolean',
            'new_device' => 'boolean',
            'via_remember' => 'boolean',
        ];
    }

    public function getTable(): string
    {
        return Sessions::table('sign_ins');
    }

    /** @param  Builder<self>  $query */
    public function scopeOwnedBy(Builder $query, Model $user): void
    {
        $query->where('user_type', $user->getMorphClass())->where('user_id', (string) $user->getKey());
    }
}
