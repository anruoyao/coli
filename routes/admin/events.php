<?php

use App\Http\Controllers\Admin\Events\ManageEventsController;
use Illuminate\Support\Facades\Route;

Route::name('admin.events.')->controller(ManageEventsController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('create', 'eventForm')->name('create');
    Route::post('/', 'saveEvent')->name('store');
    Route::get('{event}/edit', 'eventForm')->whereNumber('event')->name('edit');
    Route::put('{event}', 'saveEvent')->whereNumber('event')->name('update');
    Route::delete('{event}', 'deleteEvent')->whereNumber('event')->name('destroy');

    Route::prefix('contests')->name('contests.')->group(function () {
        Route::get('create', 'contestForm')->name('create');
        Route::post('/', 'saveContest')->name('store');
        Route::prefix('{contest}')->whereNumber('contest')->group(function () {
            Route::get('edit', 'contestForm')->name('edit');
            Route::put('/', 'saveContest')->name('update');
            Route::delete('/', 'deleteContest')->name('destroy');
            Route::post('entries/{entry}/review', 'review')->whereNumber('entry')->name('review');
            Route::post('judges', 'assign')->name('judges.assign');
            Route::delete('judges/{judge}', 'unassign')->whereNumber('judge')->name('judges.delete');
            Route::post('settle', 'settle')->name('settle');
        });
    });
});
