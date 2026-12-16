<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Ruvelo\Sessions\Http\Controllers\Api\SessionsController;
use Ruvelo\Sessions\Http\Middleware\ConfirmPassword;
use Ruvelo\Sessions\Http\Middleware\EnsureSignedIn;

// The JSON API: the signed-in person's own sessions, over the session cookie.
Route::group([
    'prefix' => config('sessions.api.prefix', 'api/sessions'),
    'domain' => config('sessions.domain'),
    'middleware' => [...config('sessions.api.middleware', ['web']), EnsureSignedIn::class],
    'as' => 'sessions.api.',
], function () {
    Route::get('/', [SessionsController::class, 'index'])->name('index');
    Route::get('sign-ins', [SessionsController::class, 'signIns'])->name('sign-ins');
    Route::delete('/', [SessionsController::class, 'destroyOthers'])->middleware(ConfirmPassword::class)->name('destroy-others');
    Route::delete('{session}', [SessionsController::class, 'destroy'])->middleware(ConfirmPassword::class)->name('destroy');
});
