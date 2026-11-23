<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ConfigController;
use App\Http\Controllers\Api\ImageController;
use App\Http\Controllers\Api\SearchController;
use App\Http\Controllers\Api\TrialController;
use Illuminate\Support\Facades\Route;

Route::get('/config', ConfigController::class);

Route::middleware('throttle:10,1')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
});

// ---- Free trial (no account): one search per visitor ----------------------
Route::prefix('trial')->name('trial.')->group(function () {
    Route::get('/status', [TrialController::class, 'status'])->name('status');
    Route::post('/image-keywords', [ImageController::class, 'keywords'])
        ->middleware('throttle:3,60')->name('image');
    Route::post('/search', [TrialController::class, 'search'])
        ->middleware(['trial.guard', 'throttle:6,1'])->name('search');
    Route::get('/searches/{search}', [TrialController::class, 'show'])
        ->middleware('throttle:120,1')->name('show');
    Route::post('/searches/{search}/cancel', [TrialController::class, 'cancel'])->name('cancel');
});

// ---- Authenticated -----------------------------------------------------------
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    Route::post('/image-keywords', [ImageController::class, 'keywords'])->middleware('throttle:20,1');

    Route::get('/searches', [SearchController::class, 'index']);
    Route::post('/searches', [SearchController::class, 'store'])->middleware('throttle:20,1');
    Route::get('/searches/{search}', [SearchController::class, 'show'])->middleware('throttle:120,1');
    Route::post('/searches/{search}/cancel', [SearchController::class, 'cancel']);
});
