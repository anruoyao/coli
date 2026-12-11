<?php

use App\Http\Controllers\Admin\Cosplay\CatalogController;
use Illuminate\Support\Facades\Route;

Route::middleware('can:admin.cosplay.manage')->name('admin.cosplay.')->controller(CatalogController::class)->group(function () {
    Route::get('works', 'works')->name('works');
    Route::get('works/{id}', 'showWork')->whereNumber('id')->name('works.show');
    Route::post('works/{id}/flag', 'flag')->whereNumber('id')->name('works.flag');
    Route::get('audit', 'audit')->name('audit');
    foreach (['series', 'characters'] as $kind) {
        Route::prefix($kind)->name($kind.'.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('create', 'edit')->name('create');
            Route::post('create', 'save')->name('store');
            Route::post('featured', 'featured')->name('featured');
            Route::get('{id}/edit', 'edit')->whereNumber('id')->name('edit');
            Route::post('{id}/edit', 'save')->whereNumber('id')->name('update');
            Route::get('{id}/merge', 'mergePreview')->whereNumber('id')->name('merge.preview');
            Route::post('{id}/merge', 'merge')->whereNumber('id')->name('merge');
        });
    }
});
