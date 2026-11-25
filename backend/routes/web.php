<?php

use App\Http\Controllers\Api\GoogleController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// ---- Google OAuth (Socialite) ----------------------------------------------
// These live in the "web" group (session middleware) so Socialite's `state`
// survives the round-trip to Google. The /api prefix keeps them reachable
// through the same Vite/Nginx proxy the SPA already uses.
Route::prefix('api/auth/google')->middleware('throttle:10,1')->group(function () {
    Route::get('/redirect', [GoogleController::class, 'redirect'])->name('oauth.google.redirect');
    Route::get('/callback', [GoogleController::class, 'callback'])->name('oauth.google.callback');
});
