<?php

declare(strict_types=1);

namespace Ruvelo\Sessions\Tests\Unit;

use Illuminate\Http\Request;
use Ruvelo\Sessions\Location\LocationResolver;
use Ruvelo\Sessions\Sessions;
use Ruvelo\Sessions\Tests\TestCase;

final class LocationTest extends TestCase
{
    protected function tearDown(): void
    {
        Sessions::resolveLocationUsing(null);

        parent::tearDown();
    }

    public function test_it_is_off_unless_you_turn_it_on(): void
    {
        // The headers can be sent by anyone when the app isn't behind that CDN.
        $this->assertNull(Sessions::location($this->request(['CF-IPCountry' => 'FR'])));
    }

    public function test_cloudflare(): void
    {
        config()->set('sessions.location', 'cloudflare');

        $this->assertSame('France', Sessions::location($this->request(['CF-IPCountry' => 'FR'])));
        $this->assertSame('Montréal, Canada', Sessions::location($this->request(['CF-IPCountry' => 'ca', 'CF-IPCity' => 'Montr%C3%A9al'])));
        $this->assertSame('Tor network', Sessions::location($this->request(['CF-IPCountry' => 'T1'])));
        $this->assertNull(Sessions::location($this->request(['CF-IPCountry' => 'XX'])));
        $this->assertNull(Sessions::location($this->request()));
    }

    public function test_cloudfront_and_vercel(): void
    {
        config()->set('sessions.location', 'cloudfront');
        $this->assertSame('Seattle, United States', Sessions::location($this->request(['CloudFront-Viewer-Country' => 'US', 'CloudFront-Viewer-City' => 'Seattle'])));

        config()->set('sessions.location', 'vercel');
        $this->assertSame('São Paulo, Brazil', Sessions::location($this->request(['X-Vercel-IP-Country' => 'BR', 'X-Vercel-IP-City' => 'S%C3%A3o%20Paulo'])));
    }

    public function test_it_strips_markup_from_the_city(): void
    {
        config()->set('sessions.location', 'cloudflare');

        $this->assertSame('Paris scriptalertscript, France', Sessions::location($this->request(['CF-IPCountry' => 'FR', 'CF-IPCity' => 'Paris <script>alert</script>'])));
    }

    public function test_country_names_follow_the_apps_language(): void
    {
        config()->set('sessions.location', 'cloudflare');
        $this->app->setLocale('fr');

        $this->assertSame('Allemagne', Sessions::location($this->request(['CF-IPCountry' => 'DE'])));
    }

    public function test_your_own_lookup(): void
    {
        Sessions::resolveLocationUsing(fn (Request $request): string => 'Near '.$request->ip());

        $this->assertSame('Near 203.0.113.9', Sessions::location($this->request()));
    }

    public function test_a_resolver_class(): void
    {
        config()->set('sessions.location', FixedLocation::class);

        $this->assertSame('Lyon, France', Sessions::location($this->request()));
    }

    public function test_an_unknown_setting_is_ignored(): void
    {
        config()->set('sessions.location', 'fastly');

        $this->assertNull(Sessions::location($this->request(['CF-IPCountry' => 'FR'])));
    }

    /** @param  array<string, string>  $headers */
    private function request(array $headers = []): Request
    {
        $request = Request::create('/', server: ['REMOTE_ADDR' => '203.0.113.9']);
        $request->headers->add($headers);

        return $request;
    }
}

final class FixedLocation implements LocationResolver
{
    public function locate(Request $request): ?string
    {
        return 'Lyon, France';
    }
}
