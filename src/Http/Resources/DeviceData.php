<?php

declare(strict_types=1);

namespace Ruvelo\Sessions\Http\Resources;

use Ruvelo\Sessions\Models\AuthSession;
use Ruvelo\Sessions\Models\SignIn;
use Ruvelo\Sessions\Support\DeviceLabel;

/**
 * The device part of the JSON: what a front end needs to show it.
 *
 * @internal
 */
final class DeviceData
{
    /**
     * @return array{label: string, icon: string, hardware: string|null, automation: string|null, browser: string|null, os: string|null, type: string}
     */
    public static function from(AuthSession|SignIn $model): array
    {
        $device = $model->deviceInfo();

        return [
            'label' => DeviceLabel::for($device),
            'icon' => DeviceLabel::icon($device),
            'hardware' => DeviceLabel::hardware($device),
            'automation' => DeviceLabel::automation($device),
            'browser' => $device->browser->name,
            'os' => $device->os->name,
            'type' => $device->type->value,
        ];
    }
}
