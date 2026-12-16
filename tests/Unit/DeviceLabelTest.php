<?php

declare(strict_types=1);

namespace Ruvelo\Sessions\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use Ruvelo\Device\Device;
use Ruvelo\Device\Testing\UserAgents;
use Ruvelo\Sessions\Support\DeviceLabel;
use Ruvelo\Sessions\Tests\TestCase;

final class DeviceLabelTest extends TestCase
{
    /** @return iterable<string, array{string, string, string|null, string}> */
    public static function devices(): iterable
    {
        yield 'Mac' => [UserAgents::CHROME_MAC, 'Chrome on macOS', null, 'desktop'];
        yield 'iPhone' => [UserAgents::IPHONE, 'Safari on iPhone', null, 'phone'];
        yield 'iPad' => [UserAgents::IPAD, 'Safari on iPad', null, 'tablet'];
        yield 'Samsung' => [UserAgents::SAMSUNG_GALAXY, 'Samsung Internet on Android', 'Samsung SM-S938B', 'phone'];
        yield 'Linux' => [UserAgents::FIREFOX_LINUX, 'Firefox on Linux', null, 'desktop'];
        yield 'Windows' => [UserAgents::EDGE_WINDOWS, 'Edge on Windows', null, 'desktop'];
        yield 'TV' => [UserAgents::SMART_TV, 'Chrome on LG TV', null, 'tv'];
        yield 'console' => [UserAgents::PLAYSTATION, 'PlayStation 5', null, 'console'];
    }

    #[DataProvider('devices')]
    public function test_it_names_the_device(string $userAgent, string $label, ?string $hardware, string $icon): void
    {
        $device = Device::fromUserAgent($userAgent);

        $this->assertSame($label, DeviceLabel::for($device));
        $this->assertSame($hardware, DeviceLabel::hardware($device));
        $this->assertSame($icon, DeviceLabel::icon($device));
        $this->assertNull(DeviceLabel::automation($device));
    }

    public function test_it_names_the_windows_version_only_when_client_hints_say_it(): void
    {
        // Windows 11 still sends "Windows NT 10.0".
        $this->assertSame('Chrome on Windows', DeviceLabel::for(Device::fromUserAgent(UserAgents::CHROME_WINDOWS)));

        $device = Device::fromUserAgent(UserAgents::CHROME_WINDOWS, [
            'Sec-CH-UA-Platform' => '"Windows"',
            'Sec-CH-UA-Platform-Version' => '"15.0.0"',
        ]);

        $this->assertSame('Chrome on Windows 11', DeviceLabel::for($device));
    }

    public function test_it_says_when_a_program_signed_in(): void
    {
        $this->assertSame('Script: curl', DeviceLabel::automation(Device::fromUserAgent(UserAgents::CURL)));
        $this->assertSame('curl', DeviceLabel::for(Device::fromUserAgent(UserAgents::CURL)));
        $this->assertSame('AI agent: ChatGPT-User', DeviceLabel::automation(Device::fromUserAgent(UserAgents::CHATGPT_USER)));
    }

    public function test_an_empty_user_agent(): void
    {
        $this->assertSame('Unknown device', DeviceLabel::for(Device::fromUserAgent('')));
    }
}
