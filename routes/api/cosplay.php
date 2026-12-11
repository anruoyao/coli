<?php

use App\Http\Controllers\Api\Cosplay\AdminCatalogController;
use App\Http\Controllers\Api\Cosplay\CatalogController;
use Illuminate\Support\Facades\Route;

Route::name('api.v1.')->controller(CatalogController::class)->group(function () {
    Route::get('series', 'series')->name('series.index');
    Route::get('series/{slug}', 'showSeries')->name('series.show');
    Route::get('series/{slug}/works', 'seriesWorks')->name('series.works');
    Route::get('characters', 'characters')->name('characters.index');
    Route::get('characters/{slug}', 'showCharacter')->name('characters.show');
    Route::get('characters/{slug}/related', 'relatedCharacters')->name('characters.related');
    Route::get('characters/{slug}/works', 'characterWorks')->name('characters.works');
    Route::get('credit-roles', 'creditRoles')->name('credit-roles.index');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('characters/{slug}/follow', 'follow')->name('characters.follow');
        Route::delete('characters/{slug}/follow', 'unfollow')->name('characters.unfollow');
    });
});

Route::prefix('admin')->name('api.v1.admin.')->middleware(['auth:sanctum', 'can:admin.cosplay.manage'])
    ->controller(AdminCatalogController::class)->group(function () {
        foreach (['series', 'characters'] as $entries) {
            Route::prefix($entries)->name($entries.'.')->group(function () {
                Route::post('/', 'store')->name('store');
                Route::patch('{id}', 'update')->whereNumber('id')->name('update');
                Route::post('{id}/merge', 'merge')->whereNumber('id')->name('merge');
            });
        }
    });
