<?php

declare(strict_types=1);

namespace Ruvelo\Sessions\Tests\Feature;

use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Vite;
use Ruvelo\Sessions\Tests\TestCase;

class TranslationsTest extends TestCase
{
    public function test_every_string_comes_from_the_language_file(): void
    {
        $this->assertSame("Where you're signed in", __('sessions::sessions.active.heading'));
        $this->assertSame('Signed out of 3 other sessions.', trans_choice('sessions::sessions.status.signed_out_others', 3, ['count' => 3]));
        $this->assertSame('There were no other sessions to sign out.', trans_choice('sessions::sessions.status.signed_out_others', 0, ['count' => 0]));
        $this->assertSame('Signed out of 1 session.', trans_choice('sessions::sessions.status.signed_out_all', 1, ['count' => 1]));
    }

    public function test_the_page_can_be_translated(): void
    {
        Lang::addLines([
            'sessions.title' => 'Sesiones',
            'sessions.active.heading' => 'Dónde has iniciado sesión',
            'sessions.active.this_device' => 'Este dispositivo',
            'sessions.device.on' => ':browser en :platform',
            'sessions.history.heading' => 'Inicios de sesión recientes',
        ], 'es', 'sessions');
        app()->setLocale('es');

        $this->signIn($this->user());

        $this->get('/settings/sessions')
            ->assertOk()
            ->assertSee('<h1>Sesiones</h1>', escape: false)
            ->assertSeeInOrder(['Dónde has iniciado sesión', 'Chrome en macOS', 'Este dispositivo', 'Inicios de sesión recientes']);
    }

    public function test_inline_styles_carry_the_csp_nonce_when_there_is_one(): void
    {
        $this->signIn($this->user());
        $this->assertStringNotContainsString('nonce=', (string) $this->get('/settings/sessions')->getContent());

        Vite::useCspNonce('abc123');
        $html = (string) $this->get('/settings/sessions')->getContent();

        $this->assertSame(2, substr_count($html, '<style'));
        $this->assertSame(2, substr_count($html, 'nonce="abc123"'));
    }
}
