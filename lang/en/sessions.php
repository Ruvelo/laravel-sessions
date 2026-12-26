<?php

declare(strict_types=1);

// Every string the package shows. Publish with
// `php artisan vendor:publish --tag=sessions-lang` and copy en/ to your
// language to translate it.

return [

    'title' => 'Sessions',
    'intro' => "These browsers are signed in to your account. If you don't recognise one, sign it out, then change your password.",
    'powered_by' => 'Powered by',
    'by_ruvelo' => 'by Ruvelo',

    'active' => [
        'heading' => "Where you're signed in",
        'sign_out_others' => 'Sign out everywhere else',
        'empty' => 'No sessions yet: they show up here from the next page you open.',
        'this_device' => 'This device',
        'active_now' => 'Active now',
        'active_ago' => 'Active :time',
        'signed_in_ago' => 'Signed in :time',
        'sign_out' => 'Sign out',
        'sign_out_of' => 'Sign out of :device',
    ],

    'history' => [
        'heading' => 'Recent sign-ins',
        'empty' => 'No sign-ins recorded yet.',
        'signed_in' => 'Signed in',
        'wrong_password' => 'Wrong password',
        'new_device' => 'New device',
    ],

    'ip' => 'IP :ip',

    'widget' => [
        'heading' => "Where you're signed in",
        'description' => "Sign out of any session you don't recognise.",
    ],

    'secure' => [
        'title' => 'Secure your account',
        'was_this_you' => 'Was this you?',
        'new_device' => "This session started on a device that hadn't signed in to your account before.",
        'signed_out' => 'That session is signed out',
        'signed_out_body' => "It can't use your account any more. If it wasn't you, change your password now: whoever signed in knew it.",
        'sign_out' => 'Sign out that session',
        'sign_out_all' => 'Sign out all :count sessions',
        'if_you' => 'If it was you, close this page: nothing changes until you press a button.',
        'change_password' => 'Change your password',
        'review' => 'Review your sessions',
    ],

    'status' => [
        'signed_out_elsewhere' => 'You were signed out from another device.',
        'signed_out_of' => 'Signed out of :device.',
        'signed_out_others' => '{0} There were no other sessions to sign out.|{1} Signed out of 1 other session.|[2,*] Signed out of :count other sessions.',
        'signed_out_all' => '{1} Signed out of 1 session.|[0,*] Signed out of :count sessions.',
        'session_signed_out' => 'That session is signed out.',
        'sign_in_required' => 'Sign in to see your sessions.',
        'password_required' => 'Password confirmation required.',
    ],

    'device' => [
        'on' => ':browser on :platform',
        'unknown' => 'Unknown device',
        'console' => 'Games console',
        'tv' => ':brand TV',
        'ai_agent' => 'AI agent: :name',
        'script' => 'Script: :name',
        'bot' => 'Bot: :name',
        'unknown_bot' => 'unknown',
        'tor' => 'Tor network',
    ],

    'mail' => [
        'subject' => 'New sign-in to :app',
        'greeting' => 'New sign-in to your account',
        'intro' => "There was a new sign-in to your :app account, on a device that hasn't signed in to it before.",
        'device' => 'Device',
        'where' => 'Where',
        'when' => 'When',
        'ai_agent' => 'This sign-in came through an AI agent (:name): a browser an AI assistant drives for someone.',
        'program' => 'This sign-in came from a program (:name), not a web browser.',
        'was_you' => "If this was you, there's nothing to do.",
        'change_password' => "If it wasn't, change your password now.",
        'sign_out_and_change' => "If it wasn't, sign that session out and change your password:",
        'sign_out' => 'Sign that session out',
        'title' => 'New sign-in: :device',
    ],

];
