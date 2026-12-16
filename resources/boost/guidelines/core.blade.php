@verbatim
## Laravel Sessions (ruvelo/laravel-sessions)

Active sessions and sign-in history for apps that sign people in with Laravel's session guard (Breeze, the starter kits, Fortify, Jetstream). It records every sign-in, lists each browser that's signed in, signs any of them out, and emails the user when a device it hasn't seen signs in. It works with every session driver: it keeps its own `auth_sessions` and `auth_sign_ins` tables. Devices are read by ruvelo/laravel-device.

### What it does on its own

- Listens to Laravel's `Login`, `Failed`, `Logout`, `OtherDeviceLogout` and `PasswordReset` events; no code in the app's login controller.
- Appends middleware to the `web` group that notes activity and signs a browser out on its next request once its session was signed out elsewhere.
- Sends `Ruvelo\Sessions\Notifications\NewSignIn` (mail) on a new device, never on someone's first sign-in. Its button is a signed link that signs that session out, even from a phone that isn't signed in.
- A password reset signs every session out (`sessions.on_password_reset`).
- Schedules `sessions:prune` daily.

### Showing the sessions

There is a page at `/settings/sessions` (`sessions.path`). In a starter kit, put the list in the existing settings page instead; it brings its own scoped styles and works in Livewire pages:

<code-snippet name="Sessions on the Security settings page" lang="blade">
<x-sessions::list />
<x-sessions::list :history="true" />
</code-snippet>

React, Vue and Inertia front ends use the JSON API over the session cookie: `GET /api/sessions`, `GET /api/sessions/sign-ins`, `DELETE /api/sessions/{id}`, `DELETE /api/sessions` (everywhere else). A 423 means "confirm the password first" (only when the app has a `password.confirm` route).

Filament: add `Ruvelo\Sessions\Integrations\Filament\SessionsWidget` to a page's header or footer widgets.

### From PHP

<code-snippet name="The PHP API" lang="php">
use Ruvelo\Sessions\Sessions;

Sessions::for($user);              // active sessions, current first
Sessions::signIns($user, 20);      // latest sign-ins, failed ones included
Sessions::current();               // this browser's session, or null
Sessions::revokeOthers($user);     // sign out everywhere else
Sessions::revokeAll($user);        // sign out everywhere, this browser too
</code-snippet>

Listen to `Ruvelo\Sessions\Events\NewDeviceSignIn` or `Ruvelo\Sessions\Events\SessionRevoked` for anything else, such as Slack alerts. To change the email, point `sessions.alerts.notification` at your own class extending `NewSignIn`.

### Things to know

- Laravel keeps one "remember me" token per user: signing a session out cycles it (`sessions.forget_remember_me`), so other remembered browsers sign in again later.
- Locations are off by default. Set `sessions.location` to `cloudflare`, `cloudfront` or `vercel` only when the app is behind that CDN, since anyone can send those headers otherwise. Or call `Sessions::resolveLocationUsing(fn ($request) => ...)`.
- Only tracked guards (`sessions.guards`) are recorded; token and API guards are not sessions.
- In tests, sign in through the app's login route or `Auth::login()`, which fire the events. `actingAs()` doesn't fire `Login`; the middleware still records that session on the next request.
@endverbatim
