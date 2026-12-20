<?php

use App\Http\Controllers\Api\User\Creator\CreatorStudioController;
use Illuminate\Support\Facades\Route;

Route::prefix('creator/studio')->controller(CreatorStudioController::class)->group(function () {
    Route::get('/summary', 'summary');
    Route::get('/library', 'library');
    Route::get('/calendar', 'calendar');
    Route::get('/posts/{post}', 'post')->whereNumber('post');
    Route::patch('/posts/{post}/schedule', 'schedule')->whereNumber('post');
    Route::get('/business', 'business');
});
