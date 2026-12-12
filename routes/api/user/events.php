<?php

use App\Http\Controllers\Api\User\Events\ContestController;
use App\Http\Controllers\Api\User\Events\EventController;
use Illuminate\Support\Facades\Route;

Route::get('events', [EventController::class, 'index']);
Route::get('events/calendar', [EventController::class, 'calendar']);
Route::get('events/bootstrap', [App\Http\Controllers\Api\Guest\GuestBootstrapController::class, 'events']);
Route::get('events/{event:slug}', [EventController::class, 'show']);

Route::prefix('contests/{contest:slug}')->controller(ContestController::class)->group(function () {
    Route::get('/', 'show');
    Route::get('entries', 'entries');
    Route::get('rankings', 'rankings');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('eligible-posts', 'posts');
        Route::post('entries', 'submit');
        Route::delete('entries/{entry}', 'withdraw')->whereNumber('entry');
        Route::match(['PUT', 'DELETE'], 'entries/{entry}/vote', 'vote')->whereNumber('entry')->middleware('throttle:api.contest-votes');
        Route::get('judge', 'judge');
        Route::put('judge/{entry}', 'score')->whereNumber('entry');
    });
});
