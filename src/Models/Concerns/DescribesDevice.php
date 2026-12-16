<?php

declare(strict_types=1);

namespace Ruvelo\Sessions\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Ruvelo\Device\Device;
use Ruvelo\Sessions\Sessions;
use Ruvelo\Sessions\Support\DeviceLabel;

/**
 * The device a session or sign-in came from, as Laravel Device read it,
 * and the person it belongs to.
 *
 * @property string $user_type
 * @property string $user_id
 * @property string $guard
 * @property array<string, mixed>|null $device
 * @property string|null $user_agent
 * @property string|null $ip_address
 * @property string|null $location
 */
trait DescribesDevice
{
    public function getConnectionName(): ?string
    {
        return Sessions::connection() ?? parent::getConnectionName();
    }

    /** @return MorphTo<Model, $this> */
    public function user(): MorphTo
    {
        return $this->morphTo('user');
    }

    /** The parsed device, rebuilt from what was stored (or read again from the User-Agent). */
    public function deviceInfo(): Device
    {
        $stored = is_array($this->device) ? Device::fromArray([...$this->device, 'user_agent' => $this->user_agent ?? '']) : null;

        return $stored ?? Device::fromUserAgent($this->user_agent ?? '');
    }

    /** "Chrome on macOS", "Safari on iPhone", "Firefox on Windows 11". */
    public function deviceLabel(): string
    {
        return DeviceLabel::for($this->deviceInfo());
    }

    /** desktop, phone, tablet, tv, console, wearable, bot or unknown: for an icon. */
    public function deviceIcon(): string
    {
        return DeviceLabel::icon($this->deviceInfo());
    }

    /** "AI agent: Claude-Agent", "Script: curl"... or null for a person's browser. */
    public function automation(): ?string
    {
        return DeviceLabel::automation($this->deviceInfo());
    }
}
