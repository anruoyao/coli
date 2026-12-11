<?php
/*
|--------------------------------------------------------------------------
| ColibriPlus - The Ultimate Social Network Web Application.
|--------------------------------------------------------------------------
| Author: Mansur Terla. Full-Stack Web Developer, UI/UX Designer.
| Website: www.terla.me
| E-mail: mansurtl.contact@gmail.com
| Instagram: @mansur_terla
| Telegram: @mansurtl_contact
|--------------------------------------------------------------------------
| Copyright (c)  ColibriPlus. All rights reserved.
|--------------------------------------------------------------------------
*/

use App\Http\Controllers\Admin\Operations\UserOverviewController;
use App\Http\Controllers\Admin\User\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('can:admin.users.view')->group(function () {
    Route::get('/', [UserOverviewController::class, 'index'])->name('admin.users.index');
    Route::get('/export', [UserOverviewController::class, 'export'])->name('admin.users.export');
    Route::get('/{userId}', [UserOverviewController::class, 'show'])->whereNumber('userId')->name('admin.users.overview');
    Route::get('/show/{userId}', [UserController::class, 'show'])->middleware('sided.layout')->name('admin.users.show');
    Route::get('/wallet/{userId}', [UserController::class, 'wallet'])->middleware(['can:admin.finance.view', 'sided.layout'])->name('admin.users.wallet');
});

Route::middleware('can:admin.users.manage')->group(function () {
    Route::post('/status', [UserOverviewController::class, 'changeStatus'])->name('admin.users.status');
    Route::post('/{userId}/appeals', [UserOverviewController::class, 'openAppeal'])->whereNumber('userId')->name('admin.users.appeals.open');
    Route::post('/{userId}/appeals/{appealId}', [UserOverviewController::class, 'resolveAppeal'])->whereNumber(['userId', 'appealId'])->name('admin.users.appeals.resolve');
    Route::post('/delete/{userId}', [UserController::class, 'destroy'])->middleware('sided.layout')->name('admin.users.destroy');
    Route::post('/authorize/{userId}', [UserController::class, 'authorize'])->name('admin.users.authorize');
    Route::post('/unauthorize/{userId}', [UserController::class, 'unauthorize'])->name('admin.users.unauthorize');
    Route::post('/authorization/{userId}/reject', [UserController::class, 'rejectAuthorization'])->name('admin.users.auth-reject');
    Route::post('/verify/{userId}', [UserController::class, 'verify'])->name('admin.users.verify');
    Route::post('/unverify/{userId}', [UserController::class, 'unverify'])->name('admin.users.unverify');
    Route::post('/block/{userId}', [UserController::class, 'block'])->name('admin.users.block');
    Route::post('/unblock/{userId}', [UserController::class, 'unblock'])->name('admin.users.unblock');
});
