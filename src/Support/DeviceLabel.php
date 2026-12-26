<?php

declare(strict_types=1);

namespace Ruvelo\Sessions\Support;

use Ruvelo\Device\BotCategory;
use Ruvelo\Device\Device;
use Ruvelo\Device\DeviceType;

/**
 * How a device reads to a person: "Chrome on macOS", "Safari on iPhone".
 */
final class DeviceLabel
{
    public static function for(Device $device): string
    {
        $browser = $device->browser->name;
        $platform = self::platform($device);

        return match (true) {
            $browser !== null && $platform !== null => __('sessions::sessions.device.on', ['browser' => $browser, 'platform' => $platform]),
            $browser !== null => $browser,
            $platform !== null => $platform,
            $device->botName !== null => $device->botName,
            default => __('sessions::sessions.device.unknown'),
        };
    }

    /** The maker and model, when the label doesn't already say it: "Samsung SM-S938B". */
    public static function hardware(Device $device): ?string
    {
        if (! $device->isMobile() || $device->model === null || $device->brand === 'Apple') {
            return null;
        }

        return $device->brand !== null && ! str_starts_with($device->model, $device->brand)
            ? "{$device->brand} {$device->model}"
            : $device->model;
    }

    /** desktop, phone, tablet, tv, console, wearable, bot or unknown. */
    public static function icon(Device $device): string
    {
        return $device->type->value;
    }

    /**
     * A sign-in by something other than a person at a browser: an AI agent
     * driving a browser for someone, or a script.
     */
    public static function automation(Device $device): ?string
    {
        if (! $device->isBot) {
            return null;
        }

        $name = $device->botName ?? __('sessions::sessions.device.unknown_bot');

        return match ($device->botCategory) {
            BotCategory::AiAssistant => __('sessions::sessions.device.ai_agent', ['name' => $name]),
            BotCategory::Tool => __('sessions::sessions.device.script', ['name' => $name]),
            null => __('sessions::sessions.device.bot', ['name' => $name]),
            default => $device->botCategory->label().": {$name}",
        };
    }

    private static function platform(Device $device): ?string
    {
        $os = $device->os;

        return match (true) {
            $device->isMobile() && $device->brand === 'Apple' && $device->model !== null => $device->model,
            $device->type === DeviceType::Tv => trim((string) __('sessions::sessions.device.tv', ['brand' => $device->brand ?? ''])),
            $device->type === DeviceType::Console => $device->model ?? $device->brand ?? (string) __('sessions::sessions.device.console'),
            // A User-Agent says "Windows NT 10.0" on Windows 11 too: only Client Hints tell them apart.
            $os->name === 'Windows' => $device->usedClientHints && $os->version !== null ? 'Windows '.$os->major() : 'Windows',
            default => $os->name,
        };
    }
}
