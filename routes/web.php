<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Ruvelo\Sessions\Http\Controllers\SecureAccountController;
use Ruvelo\Sessions\Http\Controllers\SessionsController;
use Ruvelo\Sessions\Http\Middleware\ConfirmPassword;
use Ruvelo\Sessions\Http\Middleware\EnsureSignedIn;

Route::group([
    'prefix' => config('sessions.path', 'settings/sessions'),
    'domain' => config('sessions.domain'),
    'middleware' => config('sessions.middleware', ['web']),
    'as' => 'sessions.',
], function () {
    Route::middleware(EnsureSignedIn::class)->group(function () {
        Route::get('/', [SessionsController::class, 'index'])->name('index');
        Route::delete('/', [SessionsController::class, 'destroyOthers'])->middleware(ConfirmPassword::class)->name('destroy-others');
        Route::delete('/{session}', [SessionsController::class, 'destroy'])->middleware(ConfirmPassword::class)->name('destroy');
    });

    // The new-device email's link: signed, so it works whether or not this
    // browser is signed in. Showing the page changes nothing, as mail
    // scanners open links; the button on it does.
    Route::middleware('signed')->group(function () {
        Route::get('/secure/{session}', [SecureAccountController::class, 'show'])->name('secure');
        Route::post('/secure/{session}', [SecureAccountController::class, 'update'])->middleware('throttle:10,1')->name('secure.update');
    });
});
