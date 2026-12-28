<p align="center">
  <a href="#quick-start"><strong>Quick start</strong></a> &nbsp;&nbsp;&nbsp;
  <a href="#in-a-starter-kit"><strong>Starter kits</strong></a> &nbsp;&nbsp;&nbsp;
  <a href="#configuration"><strong>Configuration</strong></a> &nbsp;&nbsp;&nbsp;
  <a href="#for-developers"><strong>Developer guide</strong></a> &nbsp;&nbsp;&nbsp;
  <a href="CHANGELOG.md"><strong>Changelog</strong></a>
</p>

<p align="center">
  <a href="https://github.com/Ruvelo/laravel-sessions/actions/workflows/tests.yml"><img src="https://github.com/Ruvelo/laravel-sessions/actions/workflows/tests.yml/badge.svg" alt="Tests"></a>
  <img src="https://img.shields.io/badge/Laravel-12%20%7C%2013-3d4eff" alt="Laravel 12 | 13">
  <img src="https://img.shields.io/badge/PHP-8.3%2B-3d4eff" alt="PHP 8.3+">
  <img src="https://img.shields.io/badge/PHPStan-level%208-3d4eff" alt="PHPStan level 8">
  <a href="LICENSE"><img src="https://img.shields.io/badge/license-MIT-3d4eff" alt="MIT license"></a>
</p>

# Laravel Sessions

See where you're signed in, sign out any device, and get an email when a new one signs in. For any Laravel app with a login page, on any session driver.

Built to [the Ruvelo Five](https://ruvelo.github.io/#five): compact, correct, clear, complete, customisable.

## Quick start

```
composer require ruvelo/laravel-sessions
php artisan migrate
```

That's it. Sign in, then open `/settings/sessions`:

- **Where you're signed in:** every browser signed in to the account, with the device ("Safari on iPhone"), IP address, when it was last active, and a "This device" tag on the one you're using.
- **Sign out** of any of them, or of all of them but this one.
- **New-device emails:** when the account is signed in to from a browser it hasn't seen before, its owner gets an email with the device, place and time, and a button that signs that session out, even when it's opened on a phone that isn't signed in.

The starter kits already have a Security settings page: [put the list there](#in-a-starter-kit) instead.

## What you get

- Works with every session driver (file, cookie, redis, database...) and with "Remember me". Laravel's own `logoutOtherDevices()` only signs everyone else out, and Jetstream's browser sessions panel needs the `database` driver.
- A sign-in history, failed passwords included, for the account's owner to look at.
- A signed-out browser is signed out on its very next request, wherever its session is stored.
- AI agents and scripts are named as such: a sign-in from a browser an AI assistant drives shows as "AI agent: ChatGPT-User", and the email says so.
- A page, a Blade component for your own settings page, a JSON API for React, Vue and Inertia, and a Filament widget.
- Signing out from the page or the API asks for the password first when your app has a `password.confirm` route, as the starter kits do.
- A password reset signs every session out.
- A daily `sessions:prune` that ends expired sessions and deletes old history.

Devices are read by [ruvelo/laravel-device](https://github.com/Ruvelo/laravel-device), which also reads Client Hints when the browser sends them: the only way to tell Windows 11 from Windows 10.

## In a starter kit

**Livewire.** Add the list to `resources/views/pages/settings/security.blade.php`, just before `</x-pages::settings.layout>`:

```blade
<section class="mt-12">
    <x-sessions::list />
</section>
```

It brings its own scoped styles and needs no JavaScript. It turns dark with the page (the `dark` class the kits put on `<html>`); `theme="system"` follows the device's setting instead. `<x-sessions::list :history="true" />` adds the latest sign-ins.

**React or Vue (Inertia).** Pass the sessions to the Security page in `app/Http/Controllers/Settings/SecurityController.php`:

```php
use Ruvelo\Sessions\Http\Resources\SessionResource;
use Ruvelo\Sessions\Sessions;

$props['sessions'] = SessionResource::collection(Sessions::for($request->user()))->resolve($request);

return Inertia::render('settings/security', $props);
```

and list them in `resources/js/pages/settings/security.tsx`, after adding `sessions: Session[]` to its `Props`:

```tsx
import { router } from '@inertiajs/react';

type Session = {
    id: number;
    current: boolean;
    device: { label: string; hardware: string | null; automation: string | null };
    location: string | null;
    ip_address: string | null;
    last_active_at: string | null;
};

// In the page, next to the password and two-factor sections:
<ul className="divide-y">
    {props.sessions.map((session) => (
        <li key={session.id} className="flex items-center justify-between py-3">
            <div>
                <p className="font-medium">{session.device.label}{session.current && ' · This device'}</p>
                <p className="text-sm text-muted-foreground">{[session.location, session.ip_address].filter(Boolean).join(' · ')}</p>
            </div>
            {!session.current && (
                <Button variant="outline" size="sm" onClick={() => router.delete(`/settings/sessions/${session.id}`, { preserveScroll: true })}>
                    Sign out
                </Button>
            )}
        </li>
    ))}
</ul>
```

Signing out goes through the package's own route, which redirects back with a `sessions.status` flash message (share it from `HandleInertiaRequests` to show it). `router.delete('/settings/sessions')` signs out everywhere else.

## Using it

### The new-device email

A browser is known by a random, encrypted cookie (`known_device`) set when it signs in. The email goes out when someone signs in to an account from a browser that never signed in to that account before; the very first sign-in of an account sends nothing. Private windows and cleared cookies count as new browsers.

The email's button opens a page that asks "Was this you?", with buttons to sign that session out or every session. Opening the link changes nothing (mail scanners open links), and it works for 7 days (`alerts.link_expires`).

- Users need the `Notifiable` trait.
- To send it through your queue: `'alerts' => ['queue' => true]` (or a queue name).
- To also show it in an in-app inbox, such as [Laravel Inbox](https://github.com/Ruvelo/laravel-inbox): add `database` to `alerts.channels`.
- To write your own: extend `Ruvelo\Sessions\Notifications\NewSignIn` and set `alerts.notification`. Or turn the email off with `SESSIONS_ALERTS=false` and listen to the `NewDeviceSignIn` event.

### Locations

Off by default. If your app is behind Cloudflare, CloudFront or Vercel, they tell you the visitor's country (and city), and the page and emails show it:

```
SESSIONS_LOCATION=cloudflare   # or cloudfront, vercel
```

Only turn it on behind that CDN: anyone can send these headers to a server that isn't. For a GeoIP database, implement `Ruvelo\Sessions\Location\LocationResolver` and put its class name there, or:

```php
Sessions::resolveLocationUsing(fn (Request $request) => $geoip->city($request->ip()));
```

IP addresses come from `$request->ip()`: behind a load balancer, [trust your proxies](https://laravel.com/docs/requests#configuring-trusted-proxies).

### "Remember me"

Laravel keeps one remember token per user, not one per browser. So when a session is signed out, the user's remember token is replaced (`forget_remember_me`): the signed-out browser can't come back with its cookie, and the user's other remembered browsers ask for the password again once their own session ends.

### The page

At `/settings/sessions` (`SESSIONS_PATH`), as a page of its own. Or turn the routes off and embed `<x-sessions::list />` wherever you like.

### Making it look like your app

Two lines in `.env` put the page, and the "Was this you?" page, inside your own layout, under your header and above your footer:

```
SESSIONS_LAYOUT=layouts.app
SESSIONS_SECTION=content
```

`SESSIONS_LAYOUT` is your Blade layout and `SESSIONS_SECTION` the section it prints the page in (`content` by default, even if your pages already use that name). The styles are printed at the top of the page; set `SESSIONS_HEAD_SECTION=head` to put them in your layout's `<head>` section instead. Page titles go in your layout's `title` section.

Then give it your colours, once, in your own CSS:

```css
:root {
    --ruvelo-bg: var(--your-background);
    --ruvelo-ink: var(--your-text);
    --ruvelo-line: var(--your-borders);
    --ruvelo-muted: var(--your-secondary-text);
    --ruvelo-accent: var(--your-brand);
    --ruvelo-on-accent: #fff;            /* text on the accent */
    --ruvelo-font: var(--your-font);
    --ruvelo-mono: var(--your-code-font);
    --ruvelo-radius: 10px;
}
```

Point them at your own variables and the page follows your dark mode, whatever switches it. Every one is optional; the other shades are worked out from them. `<x-sessions::list />` takes them too, and looks as before without them. The styles don't change your page: every rule is on the package's own `sessions-` classes, inside `.ruvelo-sessions`, so to change one, add yours (`.ruvelo-sessions .sessions-page h1 { … }`).

These settings are shared by every Ruvelo package with pages: `RUVELO_LAYOUT`, `RUVELO_SECTION` and `RUVELO_HEAD_SECTION` work for all of them, and the `SESSIONS_*` ones override them for this package alone. Nothing is copied into your app, so updates keep working. A config published before 1.2, with `layout` as a view name and `section` beside it, still works.

Without `SESSIONS_LAYOUT` the page stands on its own in the Ruvelo house style, light or dark with the system. To change it beyond that, publish the views (`php artisan vendor:publish --tag=sessions-views`) and edit them in `resources/views/vendor/sessions`; you then keep them up to date yourself.

The inline `<style>` tags carry your CSP nonce when you set one with `Vite::useCspNonce()`.

### Translations

Every string the package shows (the page, the "Was this you?" page, the email, flash and JSON messages, device labels such as "Chrome on macOS") is in `lang/en/sessions.php`, under the `sessions::` namespace, and follows the app's locale. To translate it, publish the file and add your language next to it:

```
php artisan vendor:publish --tag=sessions-lang
cp -r lang/vendor/sessions/en lang/vendor/sessions/fr
```

Dates use the app's locale too (Carbon's `diffForHumans()` and `translatedFormat()`).

## For developers

### PHP API

```php
use Ruvelo\Sessions\Sessions;

Sessions::for($user);                // active sessions (AuthSession), this browser first
Sessions::signIns($user, 20);        // latest sign-ins (SignIn), failed ones too
Sessions::current();                 // this browser's session, or null
Sessions::find($user, $id);          // one of the user's active sessions, or null
Sessions::revoke($session);          // sign one out
Sessions::revokeOthers($user);       // sign out everywhere else; returns how many
Sessions::revokeAll($user);          // everywhere, this browser too
```

Each `AuthSession` and `SignIn` has `deviceInfo()` (a `Ruvelo\Device\Device`), `deviceLabel()` ("Chrome on macOS"), `automation()` ("AI agent: ChatGPT-User", or null), `ip_address`, `location` and `user`. Sessions also have `last_active_at`, `isCurrent()` and `isActiveNow()`; sign-ins have `succeeded`, `new_device` and `via_remember`.

### JSON API

Over the session cookie, for the signed-in user only. With axios, the CSRF header is sent for you.

| Request | Returns |
|---|---|
| `GET /api/sessions` | `{data: [{id, device: {label, icon, hardware, automation, browser, os, type}, location, ip_address, current, active_now, remembered, signed_in_at, last_active_at}]}` |
| `GET /api/sessions/sign-ins` | `{data: [{id, succeeded, new_device, via_remember, device, location, ip_address, at}]}` |
| `DELETE /api/sessions/{id}` | `{message}`; 422 for the current session, 404 for anyone else's |
| `DELETE /api/sessions` | `{message, signed_out}`: everywhere else |

A `423` means the password needs confirming first: send the user to your `password.confirm` page. Turn the API off with `SESSIONS_API=false`.

### Web routes

| Route | Name |
|---|---|
| `GET /settings/sessions` | `sessions.index` |
| `DELETE /settings/sessions/{session}` | `sessions.destroy` |
| `DELETE /settings/sessions` | `sessions.destroy-others` |
| `GET` / `POST /settings/sessions/secure/{session}` (signed) | `sessions.secure`, `sessions.secure.update` |

### Events

- `Ruvelo\Sessions\Events\NewDeviceSignIn` (`user`, `session`, `signIn`): fired whether or not the email is on. Post it to Slack, require 2FA...
- `Ruvelo\Sessions\Events\SessionRevoked` (`session`): a session was signed out, from a page, the API, the email or a password reset.

### Middleware

`TrackSessions` (alias `sessions.track`) is added to the `web` group. It runs before `auth`, so a signed-out browser never gets one more page. To track only some routes, set `middleware_groups` to `[]` and add the alias yourself.

### In your tests

Sign in through your login route or `Auth::login()`, which fire Laravel's `Login` event. `actingAs()` doesn't, but the session is still recorded on its first request. Use `Notification::fake()` to check the email:

```php
Notification::assertSentTo($user, NewSignIn::class);
```

## Integrations

- **Filament** (4.14+ and 5): add `Ruvelo\Sessions\Integrations\Filament\SessionsWidget` to a page's header or footer widgets, such as your profile page. Extend it and set `protected bool $history = true;` to show sign-ins too.
- **Laravel Inbox:** add `database` to `alerts.channels`; the notification's `toArray()` is in the shape the inbox shows.
- **Laravel Boost:** the package ships guidelines, so your AI coding agent knows how to use it.

## Security notes

- Only a SHA-256 hash of each session's random token is stored. Nothing in the tables signs anyone in.
- Failed sign-ins are recorded only for accounts that exist, so the table doesn't fill up with whatever was typed in the email field.
- The email's link is signed with your `APP_KEY`, expires, only shows a page when opened, and its button is rate limited. The page sends no referrer.
- IP addresses and locations are personal data in many places. Ended sessions and sign-ins are deleted after 90 days (`keep_days`).

## Requirements

- PHP 8.3+, Laravel 12.4.1+ or 13.
- A session guard (`web`), as every starter kit, Breeze, Jetstream and Fortify app has. API tokens aren't sessions and aren't tracked.
- The `intl` extension for country names (otherwise you get "FR").

## Configuration

```
php artisan vendor:publish --tag=sessions-config
```

| Key | Default | |
|---|---|---|
| `guards` | `['web']` | Session guards to track |
| `middleware_groups` | `['web']` | Groups the tracking middleware joins |
| `touch_every` | `60` | Seconds between "last active" updates |
| `forget_remember_me` | `true` | Replace the remember token when a session is signed out |
| `confirm_password` | `true` | Ask for the password before signing out (needs a `password.confirm` route) |
| `on_password_reset` | `true` | Sign every session out on a password reset |
| `alerts.enabled` | `true` | New-device emails (`SESSIONS_ALERTS`) |
| `alerts.channels` | `['mail']` | Notification channels |
| `alerts.queue` | `null` | `null` sends straight away, `true` the default queue, or a queue name |
| `alerts.notification` | `NewSignIn::class` | Your own notification class |
| `alerts.link_expires` | `10080` | Minutes the email's link works |
| `device_cookie` | `'known_device'` | Name of the known-browser cookie |
| `location` | `null` | `cloudflare`, `cloudfront`, `vercel` or a `LocationResolver` class (`SESSIONS_LOCATION`) |
| `routes` | `true` | Register the page and email routes |
| `path` | `'settings/sessions'` | Where the page lives (`SESSIONS_PATH`) |
| `domain`, `middleware` | `null`, `['web']` | Route domain and middleware |
| `layout.view`, `layout.section`, `layout.head_section` | `null`, `'content'`, `null` | Your layout, the section the page fills, and the one for its styles (`SESSIONS_LAYOUT`, `SESSIONS_SECTION`, `SESSIONS_HEAD_SECTION`) |
| `history` | `20` | Sign-ins shown in the history |
| `api.enabled` | `true` | The JSON API (`SESSIONS_API`) |
| `api.prefix`, `api.middleware` | `'api/sessions'`, `['web']` | Its URL and middleware |
| `table_prefix` | `'auth_'` | Tables are `auth_sessions` and `auth_sign_ins` |
| `connection` | `null` | Database connection for the tables |
| `keep_days` | `90` | Days to keep ended sessions and sign-ins |
| `prune_at` | `'03:15'` | When `sessions:prune` runs; `null` to schedule it yourself |
| `run_migrations` | `true` | Run the package's migration; `false` after publishing it (`--tag=sessions-migrations`) |

The views can be published with `--tag=sessions-views`, the translations with `--tag=sessions-lang`.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md). Security issues: see [SECURITY.md](https://github.com/Ruvelo/.github/blob/main/SECURITY.md) rather than opening an issue.

## Credits

Built on [ruvelo/laravel-device](https://github.com/Ruvelo/laravel-device).

## License

MIT. See [LICENSE](LICENSE).
