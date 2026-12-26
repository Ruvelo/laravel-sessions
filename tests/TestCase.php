<?php

declare(strict_types=1);

namespace Ruvelo\Sessions\Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Orchestra\Testbench\TestCase as Orchestra;
use Ruvelo\Device\Device;
use Ruvelo\Device\DeviceServiceProvider;
use Ruvelo\Device\Testing\UserAgents;
use Ruvelo\Sessions\Models\AuthSession;
use Ruvelo\Sessions\Sessions;
use Ruvelo\Sessions\SessionsServiceProvider;
use Ruvelo\Sessions\Tests\Fixtures\User;
use Symfony\Component\HttpFoundation\Response;

abstract class TestCase extends Orchestra
{
    use RefreshDatabase;

    protected const PASSWORD = 'correct horse battery staple';

    protected function setUp(): void
    {
        parent::setUp();

        Sessions::flush();
    }

    protected function getPackageProviders($app): array
    {
        return [DeviceServiceProvider::class, SessionsServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('s', 32)));
        $app['config']->set('app.name', 'Halyard');
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', self::database());
        $app['config']->set('session.driver', 'array');
        $app['config']->set('auth.providers.users.model', User::class);
        $app['config']->set('mail.default', 'array');
    }

    /**
     * SQLite in memory, or the MySQL, MariaDB or PostgreSQL that
     * DB_CONNECTION names (CI runs the suite on each).
     *
     * @return array<string, mixed>
     */
    private static function database(): array
    {
        $driver = getenv('DB_CONNECTION') ?: 'sqlite';
        $driver = $driver === 'testing' ? 'sqlite' : $driver;

        if ($driver === 'sqlite') {
            return ['driver' => 'sqlite', 'database' => getenv('DB_DATABASE') ?: ':memory:', 'prefix' => '', 'foreign_key_constraints' => true];
        }

        return [
            'driver' => $driver,
            'host' => getenv('DB_HOST') ?: '127.0.0.1',
            'port' => getenv('DB_PORT') ?: ($driver === 'pgsql' ? '5432' : '3306'),
            'database' => getenv('DB_DATABASE') ?: 'sessions_test',
            'username' => getenv('DB_USERNAME') ?: 'root',
            'password' => getenv('DB_PASSWORD') ?: '',
            'charset' => $driver === 'pgsql' ? 'utf8' : 'utf8mb4',
            'collation' => $driver === 'pgsql' ? null : 'utf8mb4_unicode_ci',
            'prefix' => '',
            'strict' => true,
        ];
    }

    /**
     * The app's users table is a fixture migration, so RefreshDatabase
     * builds it with the package's.
     */
    protected function defineDatabaseMigrations(): void
    {
        $this->app->afterResolving('migrator', fn ($migrator) => $migrator->path(__DIR__.'/Fixtures/migrations'));
    }

    /**
     * A login form, a sign-out button and a page behind `auth`, as an app
     * with a starter kit has them.
     */
    protected function defineRoutes($router): void
    {
        $router->middleware('web')->group(function (Router $router) {
            $router->get('/login', fn () => 'login page')->name('login');

            $router->post('/login', function (Request $request) {
                if (! Auth::attempt($request->only('email', 'password'), $request->boolean('remember'))) {
                    return response('wrong password', 422);
                }

                $request->session()->regenerate();

                return 'signed in';
            });

            $router->post('/logout', function (Request $request) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return 'signed out';
            });

            $router->get('/home', fn (Request $request) => 'home for '.$request->user()?->getAttribute('name'))->middleware('auth');

            $router->post('/logout-others', function (Request $request) {
                Auth::logoutOtherDevices((string) $request->input('password'));

                return 'others signed out';
            })->middleware('auth');
        });
    }

    protected function user(string $name = 'Maya'): User
    {
        return User::query()->forceCreate([
            'name' => $name,
            'email' => strtolower($name).'@example.com',
            'password' => Hash::make(self::PASSWORD),
        ]);
    }

    /** @return TestResponse<Response> */
    protected function signIn(User $user, string $userAgent = UserAgents::CHROME_MAC, bool $remember = false, ?string $password = null): TestResponse
    {
        return $this->withHeader('User-Agent', $userAgent)->post('/login', [
            'email' => $user->email,
            'password' => $password ?? self::PASSWORD,
            'remember' => $remember ? '1' : '0',
        ]);
    }

    /** Another browser: no cookies, an empty session, nobody signed in. */
    protected function newBrowser(): void
    {
        $this->app['auth']->forgetGuards();
        $this->app['session']->driver()->invalidate();
        $this->defaultCookies = [];
        $this->unencryptedCookies = [];
        $this->defaultHeaders = [];
    }

    /** A session of this person on some other browser. */
    protected function otherSession(User $user, string $userAgent = UserAgents::FIREFOX_WINDOWS, array $attributes = []): AuthSession
    {
        $device = Device::fromUserAgent($userAgent)->toArray();
        unset($device['user_agent'], $device['languages']);

        return AuthSession::query()->create([
            'user_type' => $user->getMorphClass(),
            'user_id' => (string) $user->getKey(),
            'guard' => 'web',
            'token_hash' => Sessions::hash(Str::random(40)),
            'device' => $device,
            'user_agent' => $userAgent,
            'ip_address' => '198.51.100.7',
            'last_active_at' => now()->subMinutes(20),
            ...$attributes,
        ]);
    }

    /** The session of the browser these tests drive. */
    protected function currentSession(): ?AuthSession
    {
        $token = $this->app['session']->driver()->get(Sessions::sessionKey('web'));

        return is_string($token) ? AuthSession::query()->where('token_hash', Sessions::hash($token))->first() : null;
    }
}
