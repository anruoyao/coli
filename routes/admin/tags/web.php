<?php

use App\Http\Controllers\Admin\Tag\TagController;
use Illuminate\Support\Facades\Route;

Route::controller(TagController::class)->name('admin.tags.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/{id}', 'show')->whereNumber('id')->name('show');
    Route::post('/{id}', 'update')->whereNumber('id')->name('update');
    Route::post('/{id}/merge', 'merge')->whereNumber('id')->name('merge');
});
