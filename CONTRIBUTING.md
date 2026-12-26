# Contributing to Laravel Sessions

Thanks for helping! Bug reports, docs fixes and features are all welcome.

## Before you start

- **Bugs:** [open an issue](https://github.com/Ruvelo/laravel-sessions/issues/new/choose) with the steps to reproduce, or go straight to a pull request with a failing test.
- **Features:** open an issue first if it's more than a small change, so we can agree on the shape before you spend time on it.
- **Security issues:** don't open an issue. See [SECURITY.md](https://github.com/Ruvelo/.github/blob/main/SECURITY.md).

## Setup

You need PHP 8.3+ and Composer. No database server: tests run on in-memory SQLite.

```bash
git clone https://github.com/<you>/laravel-sessions && cd laravel-sessions
composer install
composer check
```

`composer check` runs exactly what CI runs:

| Command | What it does |
|---|---|
| `composer test` | PHPUnit, through Orchestra Testbench |
| `composer lint` | Code style check (Laravel Pint) |
| `composer format` | Fix code style |
| `composer analyse` | Static analysis (PHPStan level 8 with Larastan) |

## Making a change

1. Branch from `main`.
2. Write a test that fails without your change. Feature tests live in `tests/Feature`, unit tests in `tests/Unit`. `tests/TestCase.php` has a login route and helpers to sign in from a given browser (`signIn()`, `newBrowser()`, `otherSession()`).
3. Keep the public API stable: `Ruvelo\Sessions\Sessions`, the models, events, the `NewSignIn` notification, the `LocationResolver` contract, config keys, routes and the JSON shapes. If you must change one, say so in the PR.
4. Run `composer format` and `composer check`.
5. Add a line under **Unreleased** in [CHANGELOG.md](CHANGELOG.md).
6. Open the pull request. Screenshots help for anything visual.

## Where things live

```
src/Sessions.php                   The public PHP API, and the one write path for signing sessions out
src/Tracking/Tracker.php           Listens to Laravel's auth events: records sign-ins, sends the email
src/Http/Middleware/TrackSessions  Signs out revoked browsers and notes activity, on every web request
src/Notifications/NewSignIn.php    The new-device email
src/Support/DeviceLabel.php        "Safari on iPhone", "AI agent: ChatGPT-User"
src/Http/Controllers/              The page, the email link's page, and Api/ for the JSON API
resources/views/                   Blade views; partials/styles.blade.php carries the scoped styles
lang/en/sessions.php               Every string the package shows
```

## Style

- `declare(strict_types=1)` everywhere, typed properties and return types.
- No `@phpstan-ignore` or baseline entries: fix the cause.
- Comments explain *why*, not *what*.
- UI follows the [Ruvelo house style](https://github.com/Ruvelo/.github/blob/main/BRAND.md): CSS variables, no build step, works without JavaScript, light and dark. The list renders inside other people's apps: keep its class names prefixed with `sessions-` and its styles scoped.
- Security first: a page that only shows something must not change anything (mail scanners open links), and nothing here may let one account see or sign out another's sessions. Add a test for that whenever you add a route.

By contributing you agree that your work is released under the [MIT license](LICENSE) and that you'll follow the [code of conduct](https://github.com/Ruvelo/.github/blob/main/CODE_OF_CONDUCT.md).
