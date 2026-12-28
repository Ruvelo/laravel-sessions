# Changelog

All notable changes to this project are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project uses
[Semantic Versioning](https://semver.org/).

## [Unreleased]

## [1.2.0] - 2026-12-28

### Added

- The pages can sit inside your own layout, in your colours, with no views to publish: `SESSIONS_LAYOUT` and `SESSIONS_SECTION` (or the shared `RUVELO_LAYOUT` and `RUVELO_SECTION`) name your layout and its section, `SESSIONS_HEAD_SECTION` puts the styles in your `<head>`, and the `--ruvelo-*` CSS variables carry your colours, font and radius. `<x-sessions::list />` takes the same variables. Without them nothing changes.

### Changed

- `layout` in the config is now a block (`view`, `section`, `head_section`). A published config with `layout` as a view name and `section` beside it still works.
- The page's `<body>` class is `ruvelo-sessions` (was `sessions-layout`), and `is-current` / `is-failed` are now `sessions-item--current` / `sessions-history-item--failed`, so every class starts with the package's name. Views you published keep working: they carry their own copy of the styles.

## [1.1.0] - 2026-12-26

### Added

- Translations. Every string the package shows (both pages, the Filament widget, the new-device email and its database payload, flash and JSON messages, device labels) now comes from `lang/en/sessions.php` (`sessions::sessions.*`) and follows the app's locale. Publish with `--tag=sessions-lang`. The English wording is unchanged; apostrophes in the pages are now HTML-escaped (`&#039;`), which renders the same.
- The inline `<style>` tags carry the CSP nonce set with `Vite::useCspNonce()`. No change without one.
- CI runs the suite on MySQL 8.4, MariaDB 11 and PostgreSQL 17 as well as SQLite.

### Changed

- Dates in the email and in the page's tooltips use `translatedFormat()`, so month names follow the locale (identical in English).
- The `time` partial takes a translation key (`label`, with `:time`) instead of an English `prefix`; `prefix` still works in published views.

## [1.0.0] - 2026-12-16

### Added

- Active sessions for apps on Laravel's session guard, with any session driver: each sign-in gets a row in `auth_sessions` (device, IP address, optional location, last activity), recorded from Laravel's `Login` event, with no change to the app's login code.
- Signing sessions out: one, all others, or all. A signed-out browser is signed out on its next request by the `TrackSessions` middleware, which runs before `auth`. The user's remember token is replaced so the browser can't sign back in with its cookie (`forget_remember_me`).
- Sign-in history in `auth_sign_ins`: successful sign-ins and wrong passwords for existing accounts, with the device and whether it was new or came through "Remember me".
- New-device emails (`NewSignIn`): sent when an account is signed in to from a browser that hasn't signed in to it before (known by an encrypted cookie), never on an account's first sign-in. The button is a signed, expiring link to a "Was this you?" page that signs that session, or every session, out. Opening the link changes nothing. Queueable, with configurable channels and class.
- AI agents and scripts named as such ("AI agent: ChatGPT-User", "Script: curl") on the page, in the API and in the email, from ruvelo/laravel-device.
- A page at `/settings/sessions`, the `<x-sessions::list />` Blade component for the starter kits' settings pages, a JSON API at `/api/sessions` for React, Vue and Inertia, and a Filament widget (`SessionsWidget`).
- Password confirmation before signing out, through the app's `password.confirm` route when it has one (423 from the API).
- Every session is signed out on a password reset (`on_password_reset`).
- Locations from Cloudflare, CloudFront or Vercel headers, or your own `LocationResolver`. Off by default.
- `sessions:prune`, scheduled daily: ends expired sessions, deletes ended sessions and sign-ins older than `keep_days` (90).
- `NewDeviceSignIn` and `SessionRevoked` events, and the `Sessions` PHP API.
- Laravel Boost guidelines.

[Unreleased]: https://github.com/Ruvelo/laravel-sessions/compare/v1.2.0...HEAD
[1.2.0]: https://github.com/Ruvelo/laravel-sessions/compare/v1.1.0...v1.2.0
[1.1.0]: https://github.com/Ruvelo/laravel-sessions/compare/v1.0.0...v1.1.0
[1.0.0]: https://github.com/Ruvelo/laravel-sessions/releases/tag/v1.0.0
