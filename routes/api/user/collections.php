<?php

use App\Http\Controllers\Api\User\Collection\CollectionController;
use Illuminate\Support\Facades\Route;

Route::get('users/{username}/collections', [CollectionController::class, 'forUser'])
    ->where('username', '[A-Za-z0-9._]+')->name('api.v1.users.collections');

Route::prefix('collections')->name('api.v1.collections.')->controller(CollectionController::class)->group(function () {
    Route::get('feed', 'feed')->name('feed');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
    });

    Route::prefix('{slug}')->group(function () {
        Route::get('/', 'show')->name('show');
        Route::get('reader/{hashId}', 'read')->whereAlphaNumeric('hashId')->name('read');

        Route::middleware('auth:sanctum')->group(function () {
            Route::patch('/', 'update')->name('update');
            Route::delete('/', 'destroy')->name('destroy');
            Route::patch('posts/reorder', 'reorderPosts')->name('posts.reorder');
            Route::post('posts/{post}', 'addPost')->whereNumber('post')->name('posts.store');
            Route::delete('posts/{post}', 'removePost')->whereNumber('post')->name('posts.destroy');
            Route::post('follow', 'follow')->name('follow');
            Route::delete('follow', 'unfollow')->name('unfollow');
        });
    });
});
