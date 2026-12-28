<?php

declare(strict_types=1);

namespace Ruvelo\Sessions;

use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\OtherDeviceLogout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Contracts\Http\Kernel as HttpKernelContract;
use Illuminate\Foundation\Http\Kernel as HttpKernel;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Ruvelo\Sessions\Console\PruneCommand;
use Ruvelo\Sessions\Http\Middleware\TrackSessions;
use Ruvelo\Sessions\Tracking\Tracker;
use Ruvelo\Sessions\View\Components\SessionList;

final class SessionsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/sessions.php', 'sessions');

        $this->app->singleton(Tracker::class);
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'sessions');
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'sessions');
        Blade::component(SessionList::class, 'sessions::list');

        View::composer(['sessions::layout', 'sessions::index', 'sessions::secure'], function ($view): void {
            $layout = config('sessions.layout');

            // A config published before 1.2 has `layout` as a view name and `section` beside it.
            if (! is_array($layout)) {
                $layout = ['view' => $layout, 'section' => config('sessions.section')];
            }

            $host = is_string($layout['view'] ?? null) && $layout['view'] !== '' ? $layout['view'] : null;
            $head = $layout['head_section'] ?? null;

            $view->with('sessionsHost', $host);
            $view->with('sessionsSection', is_string($layout['section'] ?? null) && $layout['section'] !== '' ? $layout['section'] : 'content');
            $view->with('sessionsHead', is_string($head) && $head !== '' ? $head : null);
            // Views published before 1.2 extend this one.
            $view->with('sessionsLayout', $host ?? 'sessions::layout');
        });

        Event::listen(Login::class, [Tracker::class, 'signedIn']);
        Event::listen(Failed::class, [Tracker::class, 'failed']);
        Event::listen(Logout::class, [Tracker::class, 'signedOut']);
        Event::listen(OtherDeviceLogout::class, [Tracker::class, 'otherDevicesSignedOut']);
        Event::listen(PasswordReset::class, [Tracker::class, 'passwordReset']);

        $router = $this->app->make(Router::class);
        $router->aliasMiddleware('sessions.track', TrackSessions::class);

        foreach ((array) config('sessions.middleware_groups', ['web']) as $group) {
            if (is_string($group) && $group !== '') {
                $this->appendToGroup($router, $group, TrackSessions::class);
            }
        }

        $this->runBeforeAuthentication($router);

        if (config('sessions.routes', true)) {
            $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
        }

        if (config('sessions.api.enabled', true)) {
            $this->loadRoutesFrom(__DIR__.'/../routes/api.php');
        }

        if (config('sessions.run_migrations', true)) {
            $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        }

        if ($this->app->runningInConsole()) {
            $this->commands([PruneCommand::class]);

            $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
                $time = config('sessions.prune_at');

                if (is_string($time) && $time !== '') {
                    $schedule->command('sessions:prune')->dailyAt($time)->withoutOverlapping();
                }
            });

            $this->publishes([
                __DIR__.'/../config/sessions.php' => $this->app->configPath('sessions.php'),
            ], 'sessions-config');

            $this->publishes([
                __DIR__.'/../resources/views' => $this->app->resourcePath('views/vendor/sessions'),
            ], 'sessions-views');

            $this->publishes([
                __DIR__.'/../lang' => $this->app->langPath('vendor/sessions'),
            ], 'sessions-lang');

            $this->publishesMigrations([
                __DIR__.'/../database/migrations' => $this->app->databasePath('migrations'),
            ], 'sessions-migrations');
        }
    }

    /**
     * Laravel sorts route middleware by priority, which would put a route's
     * `auth` ahead of anything appended to the web group: a signed-out
     * browser would get one more page. Checking first lets `auth` see a
     * guest.
     */
    private function runBeforeAuthentication(Router $router): void
    {
        $kernel = $this->app->bound(HttpKernelContract::class) ? $this->app->make(HttpKernelContract::class) : null;

        if ($kernel instanceof HttpKernel) {
            $kernel->addToMiddlewarePriorityBefore(AuthenticatesRequests::class, TrackSessions::class);

            return;
        }

        $priority = array_values(array_diff($router->middlewarePriority, [TrackSessions::class]));
        $index = array_search(AuthenticatesRequests::class, $priority, true);
        array_splice($priority, $index === false ? count($priority) : $index, 0, [TrackSessions::class]);
        $router->middlewarePriority = $priority;
    }

    /**
     * Through the HTTP kernel when it has the group, since the kernel copies
     * its groups over the router's whenever they change.
     */
    private function appendToGroup(Router $router, string $group, string $middleware): void
    {
        $kernel = $this->app->bound(HttpKernelContract::class) ? $this->app->make(HttpKernelContract::class) : null;

        if ($kernel instanceof HttpKernel && array_key_exists($group, $kernel->getMiddlewareGroups())) {
            $kernel->appendMiddlewareToGroup($group, $middleware);

            return;
        }

        $router->pushMiddlewareToGroup($group, $middleware);
    }
}
