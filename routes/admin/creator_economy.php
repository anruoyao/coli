<?php

use App\Http\Controllers\Admin\CreatorEconomy\CreatorEconomyController;
use Illuminate\Support\Facades\Route;

Route::get('/', [CreatorEconomyController::class, 'index'])->name('admin.creator-economy.index');
Route::get('/export', [CreatorEconomyController::class, 'export'])->name('admin.creator-economy.export');
Route::patch('/gifts/{transaction}/flag', [CreatorEconomyController::class, 'flagGift'])->whereNumber('transaction')->middleware('can:admin.finance.manage')->name('admin.creator-economy.gifts.flag');
Route::post('/gifts/{transaction}/refund', [CreatorEconomyController::class, 'refundGift'])->whereNumber('transaction')->middleware('can:admin.finance.manage')->name('admin.creator-economy.gifts.refund');
Route::patch('/memberships/{membership}/flag', [CreatorEconomyController::class, 'flagMembership'])->whereNumber('membership')->middleware('can:admin.finance.manage')->name('admin.creator-economy.memberships.flag');
Route::post('/memberships/{membership}/refund', [CreatorEconomyController::class, 'refundMembership'])->whereNumber('membership')->middleware('can:admin.finance.manage')->name('admin.creator-economy.memberships.refund');
