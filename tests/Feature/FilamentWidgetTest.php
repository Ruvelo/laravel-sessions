<?php

declare(strict_types=1);

namespace Ruvelo\Sessions\Tests\Feature;

use Filament\Support\SupportServiceProvider;
use Filament\Widgets\Widget;
use Filament\Widgets\WidgetsServiceProvider;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Livewire\LivewireServiceProvider;
use Ruvelo\Device\Testing\UserAgents;
use Ruvelo\Sessions\Integrations\Filament\SessionsWidget;
use Ruvelo\Sessions\Tests\TestCase;

final class FilamentWidgetTest extends TestCase
{
    protected function setUp(): void
    {
        if (! class_exists(Widget::class)) {
            $this->markTestSkipped('filament/widgets is not installed.');
        }

        parent::setUp();
    }

    protected function getPackageProviders($app): array
    {
        return [
            ...parent::getPackageProviders($app),
            LivewireServiceProvider::class,
            SupportServiceProvider::class,
            WidgetsServiceProvider::class,
        ];
    }

    public function test_it_lists_the_sessions_in_a_panel(): void
    {
        // A page with the widget, rendered with the browser's session as a
        // panel page is. (Livewire::test renders without middleware.)
        Route::middleware('web')->get('/panel', fn () => Blade::render('@livewire($widget)', ['widget' => SessionsWidget::class]));
        $user = $this->user();
        $this->signIn($user);
        $other = $this->otherSession($user, UserAgents::IPHONE);

        $this->get('/panel')
            ->assertOk()
            ->assertSee("Where you're signed in")
            ->assertSee('Chrome on macOS')
            ->assertSee('This device')
            ->assertSee('Safari on iPhone')
            ->assertSee(route('sessions.destroy', $other->id), false)
            ->assertDontSee('Recent sign-ins');
    }

    public function test_it_can_show_the_history(): void
    {
        $this->signIn($this->user());

        Livewire::test(HistoryWidget::class)->assertSee('Recent sign-ins');
    }
}

final class HistoryWidget extends SessionsWidget
{
    protected bool $history = true;
}
