<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\Collection\CollectionController;

Route::get('/', [CollectionController::class, 'index'])->name('admin.collections.index');
Route::get('/export', [CollectionController::class, 'export'])->name('admin.collections.export');
Route::get('/{collectionId}', [CollectionController::class, 'show'])
    ->whereNumber('collectionId')
    ->name('admin.collections.show');
Route::post('/{collectionId}/update', [CollectionController::class, 'update'])
    ->whereNumber('collectionId')
    ->name('admin.collections.update');
Route::post('/{collectionId}/approve', [CollectionController::class, 'approve'])
    ->whereNumber('collectionId')
    ->name('admin.collections.approve');
Route::post('/{collectionId}/reject', [CollectionController::class, 'reject'])
    ->whereNumber('collectionId')
    ->name('admin.collections.reject');
Route::post('/{collectionId}/publish', [CollectionController::class, 'publish'])
    ->whereNumber('collectionId')
    ->name('admin.collections.publish');
Route::post('/{collectionId}/unpublish', [CollectionController::class, 'unpublish'])
    ->whereNumber('collectionId')
    ->name('admin.collections.unpublish');
Route::post('/{collectionId}/featured', [CollectionController::class, 'featured'])
    ->whereNumber('collectionId')
    ->name('admin.collections.featured');
Route::post('/{collectionId}/merge', [CollectionController::class, 'merge'])
    ->whereNumber('collectionId')
    ->name('admin.collections.merge');
Route::post('/{collectionId}/posts/reorder', [CollectionController::class, 'reorderPosts'])
    ->whereNumber('collectionId')
    ->name('admin.collections.posts.reorder');
Route::post('/{collectionId}/posts/{postId}/remove', [CollectionController::class, 'removePost'])
    ->whereNumber('collectionId')
    ->whereNumber('postId')
    ->name('admin.collections.posts.remove');
Route::post('/{collectionId}/delete', [CollectionController::class, 'destroy'])
    ->whereNumber('collectionId')
    ->name('admin.collections.destroy');
