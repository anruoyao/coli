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

use Illuminate\Support\Facades\Route;

Route::get('/', [App\Http\Controllers\Admin\Payment\PaymentController::class, 'index'])->name('admin.payments.index');

Route::get('/show/{paymentId}', [App\Http\Controllers\Admin\Payment\PaymentController::class, 'show'])->name('admin.payments.show');

Route::controller(App\Http\Controllers\Admin\Payment\PaymentIntentController::class)->group(function () {
    Route::get('/intents', 'index')->name('admin.payments.intents');
    Route::get('/intents/{intent:uuid}', 'show')->whereUuid('intent')->name('admin.payments.intents.show');
    Route::get('/gateways', 'gateways')->name('admin.payments.gateways');
    Route::middleware('can:admin.finance.manage')->group(function () {
        Route::post('/intents/{intent:uuid}/refund/confirm', 'confirmRefund')->whereUuid('intent')->name('admin.payments.refunds.confirm');
        Route::post('/intents/{intent:uuid}/refund', 'refund')->whereUuid('intent')->name('admin.payments.refunds.store');
        Route::post('/gateways/default', 'updateDefault')->name('admin.payments.gateways.default');
    });
});
