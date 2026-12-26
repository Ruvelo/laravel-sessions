<?php

declare(strict_types=1);

namespace Ruvelo\Sessions\Location;

use Illuminate\Http\Request;
use Locale;

/**
 * The location a CDN puts in request headers. Only trust it behind that
 * CDN: anyone can send these headers to a server that isn't.
 */
final class HeaderLocation implements LocationResolver
{
    /** @var array<string, array{country: string, city: string}> */
    public const PRESETS = [
        // CF-IPCity needs Cloudflare's "Add visitor location headers" transform.
        'cloudflare' => ['country' => 'CF-IPCountry', 'city' => 'CF-IPCity'],
        'cloudfront' => ['country' => 'CloudFront-Viewer-Country', 'city' => 'CloudFront-Viewer-City'],
        'vercel' => ['country' => 'X-Vercel-IP-Country', 'city' => 'X-Vercel-IP-City'],
    ];

    public function __construct(private readonly string $preset) {}

    public function locate(Request $request): ?string
    {
        $headers = self::PRESETS[$this->preset] ?? null;

        if ($headers === null) {
            return null;
        }

        $country = self::country((string) $request->header($headers['country'], ''));
        $city = self::clean(rawurldecode((string) $request->header($headers['city'], '')));

        return match (true) {
            $country === null => null,
            $city !== '' => "{$city}, {$country}",
            default => $country,
        };
    }

    /** "FR" to "France", in the app's language when intl is installed. */
    private static function country(string $code): ?string
    {
        $code = strtoupper(trim($code));

        return match (true) {
            $code === 'T1' => (string) __('sessions::sessions.device.tor'),
            ! preg_match('/^[A-Z]{2}$/', $code) || $code === 'XX' => null,
            class_exists(Locale::class) => Locale::getDisplayRegion('-'.$code, app()->getLocale()) ?: $code,
            default => $code,
        };
    }

    private static function clean(string $value): string
    {
        return trim((string) preg_replace('/[^\p{L}\p{M}\p{N} .\'-]+/u', '', mb_substr($value, 0, 100)));
    }
}
