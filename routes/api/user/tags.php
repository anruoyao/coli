<?php

use App\Http\Controllers\Api\User\TagController;
use Illuminate\Support\Facades\Route;

Route::get('/tags/trending', [TagController::class, 'trending'])->name('api.v1.tags.trending');
Route::get('/tags/search', [TagController::class, 'search'])->name('api.v1.tags.search');
Route::get('/tags/{slug}/posts', [TagController::class, 'posts'])->name('api.v1.tags.posts');
Route::get('/tags/{slug}', [TagController::class, 'show'])->name('api.v1.tags.show');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me/tags', [TagController::class, 'mine'])->name('api.v1.me.tags');
    Route::post('/tags/{slug}/follow', [TagController::class, 'follow'])->name('api.v1.tags.follow');
    Route::delete('/tags/{slug}/follow', [TagController::class, 'unfollow'])->name('api.v1.tags.unfollow');
});
