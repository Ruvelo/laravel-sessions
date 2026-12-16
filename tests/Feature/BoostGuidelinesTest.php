<?php

declare(strict_types=1);

namespace Ruvelo\Sessions\Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Ruvelo\Sessions\Sessions;
use Ruvelo\Sessions\Tests\TestCase;

/**
 * Laravel Boost picks up third-party guidelines from
 * resources/boost/guidelines/core.blade.php and renders them with Blade.
 */
final class BoostGuidelinesTest extends TestCase
{
    private const PATH = __DIR__.'/../../resources/boost/guidelines/core.blade.php';

    public function test_the_guidelines_are_static_blade(): void
    {
        $source = $this->source();

        $this->assertStringStartsWith('@verbatim', $source);
        $this->assertStringEndsWith('@endverbatim', trim($source));
        $this->assertStringNotContainsString('<?php', Blade::compileString($source));

        $rendered = Blade::render($source);

        $this->assertStringStartsWith('## Laravel Sessions (ruvelo/laravel-sessions)', trim($rendered));
        $this->assertStringContainsString('<x-sessions::list :history="true" />', $rendered);
        $this->assertSame(substr_count($rendered, '<code-snippet '), substr_count($rendered, '</code-snippet>'));
        $this->assertLessThan(1000, str_word_count($rendered), 'Guidelines are loaded up front: keep them short.');
    }

    public function test_the_classes_it_names_exist(): void
    {
        preg_match_all('/Ruvelo\\\\Sessions\\\\[A-Za-z\\\\]+/', $this->source(), $matches);

        $this->assertNotEmpty($matches[0]);

        foreach (array_unique($matches[0]) as $class) {
            $this->assertTrue(class_exists($class), "{$class} doesn't exist.");
        }
    }

    public function test_the_config_keys_and_routes_it_names_exist(): void
    {
        preg_match_all('/`(sessions\.[a-z_.]+)`/', $this->source(), $matches);

        $this->assertNotEmpty($matches[1]);

        foreach (array_unique($matches[1]) as $key) {
            $this->assertTrue(config()->has($key), "config('{$key}') doesn't exist.");
        }

        preg_match_all('#`(GET|DELETE) (/api/sessions[^`]*)`#', $this->source(), $routes, PREG_SET_ORDER);

        $this->assertCount(4, $routes);

        foreach ($routes as [, $method, $uri]) {
            $uri = ltrim(str_replace('{id}', '{session}', $uri), '/');
            $found = collect(app('router')->getRoutes()->getRoutes())->contains(fn ($route): bool => $route->uri() === $uri && in_array($method, $route->methods(), true));

            $this->assertTrue($found, "{$method} {$uri} isn't a route.");
        }
    }

    public function test_the_php_example_calls_methods_that_exist(): void
    {
        preg_match_all('/Sessions::([a-zA-Z]+)\(/', $this->source(), $matches);

        foreach (array_unique($matches[1]) as $method) {
            $this->assertTrue(method_exists(Sessions::class, $method), "Sessions::{$method}() doesn't exist.");
        }
    }

    private function source(): string
    {
        return (string) file_get_contents(self::PATH);
    }
}
