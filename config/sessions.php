<?php

declare(strict_types=1);

use Ruvelo\Sessions\Notifications\NewSignIn;

return [

    /*
    |--------------------------------------------------------------------------
    | Guards
    |--------------------------------------------------------------------------
    |
    | The session guards whose sign-ins are tracked. Token guards (Sanctum
    | API tokens, Passport) have no browser session to show or sign out, so
    | they're skipped even if listed.
    |
    */

    'guards' => ['web'],

    /*
    |--------------------------------------------------------------------------
    | Tracking
    |--------------------------------------------------------------------------
    |
    | The TrackSessions middleware is added to these middleware groups. On
    | each signed-in request it checks the session hasn't been signed out
    | from elsewhere (one indexed query), and records activity at most once
    | every `touch_every` seconds. Set the groups to [] and add the
    | `sessions.track` middleware yourself to track only some routes.
    |
    */

    'middleware_groups' => ['web'],

    'touch_every' => 60,

    /*
    |--------------------------------------------------------------------------
    | Signing sessions out
    |--------------------------------------------------------------------------
    |
    | A session that's signed out is ended on its next request, whatever the
    | session driver. `forget_remember_me` also cancels every "Remember me"
    | cookie of that person (Laravel keeps one remember token per user), so
    | a signed-out browser can't sign back in with its cookie once its
    | session expires. Their other browsers stay signed in until their own
    | session ends. Turn it off only if you don't use "Remember me".
    |
    | `confirm_password` asks for the password before signing sessions out,
    | through your app's `password.confirm` route (the starter kits have
    | one); without that route it's skipped.
    |
    | `on_password_reset` signs every session out on Laravel's
    | PasswordReset event, which the starter kits, Breeze and Fortify fire
    | when someone resets a forgotten password.
    |
    */

    'forget_remember_me' => true,

    'confirm_password' => true,

    'on_password_reset' => true,

    /*
    |--------------------------------------------------------------------------
    | New-device emails
    |--------------------------------------------------------------------------
    |
    | When someone signs in from a browser that hasn't signed in to their
    | account before, they get an email with the device, place and time,
    | and a link to sign that session out. A browser is known by a long-
    | lived, encrypted cookie set when it signs in; private windows and
    | cleared cookies count as new. The first sign-in of an account sends
    | nothing. Users need the Notifiable trait.
    |
    | `channels` are the notification channels (add `database` to show it
    | in an in-app inbox too). `queue` sends it through your queue: null
    | sends it straight away, true uses the default queue, or name one.
    | `notification` lets you swap in your own class (extend NewSignIn).
    | `link_expires` is how long, in minutes, the email's link works.
    |
    */

    'alerts' => [
        'enabled' => (bool) env('SESSIONS_ALERTS', true),
        'channels' => ['mail'],
        'queue' => null,
        'notification' => NewSignIn::class,
        'link_expires' => 60 * 24 * 7,
    ],

    'device_cookie' => 'known_device',

    /*
    |--------------------------------------------------------------------------
    | Location
    |--------------------------------------------------------------------------
    |
    | Where a sign-in came from, from your CDN's location headers:
    | `cloudflare` (CF-IPCountry, and CF-IPCity with Cloudflare's visitor
    | location headers on), `cloudfront` or `vercel`. Off by default:
    | turn it on only behind that CDN, as anyone can send these headers
    | to a server that isn't. A class implementing LocationResolver works
    | too, for a GeoIP database for instance.
    |
    */

    'location' => env('SESSIONS_LOCATION'),

    /*
    |--------------------------------------------------------------------------
    | Pages
    |--------------------------------------------------------------------------
    |
    | The sessions page lives at `path` (/settings/sessions). Guests go to
    | your `login` route if you have one, and get a 403 if you don't. Set
    | `routes` to false to register your own (copy routes/web.php).
    |
    | `layout`: by default the pages stand on their own. Name one of your
    | layouts (e.g. `layouts.app`) and they sit inside that layout's
    | `section`, under your header and above your footer, with the title in
    | its `title` section. Their styles go in `head_section` if you name
    | one, else at the top of the page. They take your colours from the
    | --ruvelo-* CSS variables (see the README). The RUVELO_* settings are
    | shared by every Ruvelo package with pages. Or embed
    | <x-sessions::list /> in a page of your own, such as the starter kits'
    | Security settings.
    |
    */

    'routes' => true,

    'path' => env('SESSIONS_PATH', 'settings/sessions'),

    'domain' => null,

    'middleware' => ['web'],

    'layout' => [
        'view' => env('SESSIONS_LAYOUT', env('RUVELO_LAYOUT')),
        'section' => env('SESSIONS_SECTION', env('RUVELO_SECTION', 'content')),
        'head_section' => env('SESSIONS_HEAD_SECTION', env('RUVELO_HEAD_SECTION')),
    ],

    'history' => 20,

    /*
    |--------------------------------------------------------------------------
    | JSON API
    |--------------------------------------------------------------------------
    |
    | For React, Vue and Inertia front ends. It only ever shows and signs
    | out the signed-in person's own sessions, over the session cookie:
    | keep `web` in the middleware.
    |
    */

    'api' => [
        'enabled' => (bool) env('SESSIONS_API', true),
        'prefix' => 'api/sessions',
        'middleware' => ['web'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Storage
    |--------------------------------------------------------------------------
    |
    | Two tables: {prefix}sessions (one row per signed-in browser) and
    | {prefix}sign_ins (each sign-in, and each failed password for an
    | existing account). Ended sessions and sign-ins are deleted after
    | `keep_days` by `sessions:prune`, which the package schedules daily
    | at `prune_at` (null to schedule it yourself). Set `run_migrations`
    | to false if you publish the migration and run it yourself.
    |
    */

    'table_prefix' => 'auth_',

    'connection' => null,

    'keep_days' => 90,

    'prune_at' => '03:15',

    'run_migrations' => true,

];
