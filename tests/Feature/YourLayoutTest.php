<?php

declare(strict_types=1);

namespace Ruvelo\Sessions\Tests\Feature;

use Illuminate\Support\Facades\Vite;
use Ruvelo\Sessions\Tests\TestCase;

final class YourLayoutTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);
        $app['view']->addLocation(__DIR__.'/../Fixtures/views');
    }

    public function test_without_a_layout_the_page_stands_on_its_own(): void
    {
        $this->signIn($this->user());

        $this->get('/settings/sessions')->assertOk()
            ->assertSee('<body class="ruvelo-sessions">', false)
            ->assertSee('prefers-color-scheme', false)
            ->assertSee('Chrome on macOS')
            ->assertDontSee('ruvelo-sessions--embedded')
            ->assertDontSee('--ruvelo-', false);
    }

    public function test_inside_your_layout_between_your_header_and_footer(): void
    {
        config(['sessions.layout.view' => 'site']);
        $this->signIn($this->user());

        $html = $this->get('/settings/sessions')->assertOk()
            ->assertSeeInOrder(["The site's header", 'ruvelo-sessions--embedded', 'Chrome on macOS', "The site's footer"], false)
            ->assertSee('<title>Sessions · Site</title>', false)
            ->assertSee('var(--ruvelo-accent', false)
            ->assertDontSee('sessions-bar')
            ->getContent();

        // It leaves your page alone: no colours on :root, no colour scheme, no OS dark mode.
        $this->assertStringNotContainsString(':root', (string) $html);
        $this->assertStringNotContainsString('color-scheme', (string) $html);
        $this->assertSame(1, substr_count((string) $html, 'class="sessions-main"'));
    }

    public function test_styles_go_in_your_head_section_when_you_name_one(): void
    {
        config(['sessions.layout.view' => 'site', 'sessions.layout.head_section' => 'head']);
        $this->signIn($this->user());

        $this->get('/settings/sessions')->assertOk()
            ->assertSeeInOrder(['<head>', '<style', '</head>', "The site's header", 'ruvelo-sessions--embedded'], false);
    }

    public function test_any_section_name_works(): void
    {
        file_put_contents($path = sys_get_temp_dir().'/sessions-other-'.getmypid().'.blade.php', '<main>@yield(\'main\')</main>');
        $this->app['view']->getFinder()->addLocation(dirname($path));
        config(['sessions.layout.view' => basename($path, '.blade.php'), 'sessions.layout.section' => 'main']);
        $this->signIn($this->user());

        try {
            $this->get('/settings/sessions')->assertOk()->assertSeeInOrder(['<main>', 'ruvelo-sessions--embedded', 'Chrome on macOS', '</main>'], false);
        } finally {
            unlink($path);
        }
    }

    public function test_the_shared_ruvelo_settings_work_and_sessions_ones_win(): void
    {
        $this->assertSame('content', config('sessions.layout.section'));

        putenv('RUVELO_LAYOUT=site');
        putenv('SESSIONS_SECTION=main');
        try {
            $config = require __DIR__.'/../../config/sessions.php';
        } finally {
            putenv('RUVELO_LAYOUT');
            putenv('SESSIONS_SECTION');
        }

        $this->assertSame(['view' => 'site', 'section' => 'main', 'head_section' => null], $config['layout']);
    }

    public function test_the_style_tag_carries_the_csp_nonce_inside_your_layout(): void
    {
        config(['sessions.layout.view' => 'site']);
        Vite::useCspNonce('n0nce');
        $this->signIn($this->user());

        $html = (string) $this->get('/settings/sessions')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '<style'));
        $this->assertSame(1, substr_count($html, 'nonce="n0nce"'));
    }

    public function test_the_list_in_a_page_of_yours_takes_your_colours(): void
    {
        $this->signIn($this->user());

        $html = (string) $this->blade('<x-sessions::list />');

        $this->assertStringContainsString('--sessions-accent: var(--ruvelo-accent, #3d4eff);', $html);
        $this->assertStringContainsString('--sessions-sans: var(--ruvelo-font, "Geist"', $html);
    }
}
