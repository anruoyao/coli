<?php

use App\Http\Controllers\Admin\Compliance\DmcaController;
use Illuminate\Support\Facades\Route;

Route::name('admin.dmca.')->controller(DmcaController::class)->middleware('can:admin.moderation.view')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/{complaint}', 'show')->whereNumber('complaint')->name('show');
    Route::post('/{complaint}', 'decide')->whereNumber('complaint')->middleware('can:admin.moderation.decide')->name('decide');
});
