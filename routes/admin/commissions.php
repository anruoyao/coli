<?php

use App\Http\Controllers\Admin\Commissions\CommissionController;
use Illuminate\Support\Facades\Route;

Route::get('/', [CommissionController::class, 'index'])->name('admin.commissions.index');
Route::get('/orders/{uuid}', [CommissionController::class, 'show'])->whereUuid('uuid')->name('admin.commissions.show');
Route::post('/disputes/{disputeId}/resolve', [CommissionController::class, 'resolve'])
    ->whereNumber('disputeId')->middleware('can:admin.finance.manage')->name('admin.commissions.resolve');
