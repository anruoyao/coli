<?php

use App\Http\Controllers\Api\User\Creator\ContentToolsController;
use Illuminate\Support\Facades\Route;

Route::prefix('post/drafts')->group(function () {
    Route::get('/', [ContentToolsController::class, 'drafts']);
    Route::put('/{key}', [ContentToolsController::class, 'saveDraft'])->where('key', '[A-Za-z0-9._-]+');
    Route::delete('/{key}', [ContentToolsController::class, 'deleteDraft'])->where('key', '[A-Za-z0-9._-]+');
});

Route::prefix('creator')->group(function () {
    Route::get('/calendar', [ContentToolsController::class, 'calendar']);
    Route::post('/posts/{post}/publish-now', [ContentToolsController::class, 'publishNow'])->whereNumber('post');
    Route::post('/posts/{post}/cancel-schedule', [ContentToolsController::class, 'cancelScheduled'])->whereNumber('post');
});
