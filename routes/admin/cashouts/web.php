<?php

use Illuminate\Support\Facades\Route;

Route::get('/', [App\Http\Controllers\Admin\Cashout\CashoutController::class, 'index'])->name('admin.cashouts.index');

Route::middleware('sided.layout')->get('/{cashoutId}/show', [App\Http\Controllers\Admin\Cashout\CashoutController::class, 'show'])->name('admin.cashouts.show');

Route::post('/delete/{cashoutId}', [App\Http\Controllers\Admin\Cashout\CashoutController::class, 'destroy'])->middleware('can:admin.finance.manage')->name('admin.cashouts.destroy');

Route::post('/reject/{cashoutId}', [App\Http\Controllers\Admin\Cashout\CashoutController::class, 'reject'])->middleware('can:admin.finance.manage')->name('admin.cashouts.reject');

Route::post('/mark-as-paid/{cashoutId}', [App\Http\Controllers\Admin\Cashout\CashoutController::class, 'markAsPaid'])->middleware('can:admin.finance.manage')->name('admin.cashouts.mark_as_paid');

Route::prefix('creators')->name('admin.cashouts.creators.')->middleware('can:admin.finance.view')->group(function (): void {
    Route::get('/', [App\Http\Controllers\Admin\Cashout\CreatorCashoutController::class, 'index'])->name('index');
    Route::get('/{withdrawal}', [App\Http\Controllers\Admin\Cashout\CreatorCashoutController::class, 'show'])->whereNumber('withdrawal')->name('show');
    Route::get('/{withdrawal}/qr', [App\Http\Controllers\Admin\Cashout\CreatorCashoutController::class, 'qr'])->whereNumber('withdrawal')->name('qr');
    Route::post('/{withdrawal}/reject', [App\Http\Controllers\Admin\Cashout\CreatorCashoutController::class, 'reject'])->whereNumber('withdrawal')->middleware('can:admin.finance.manage')->name('reject');
    Route::post('/{withdrawal}/paid', [App\Http\Controllers\Admin\Cashout\CreatorCashoutController::class, 'paid'])->whereNumber('withdrawal')->middleware('can:admin.finance.manage')->name('paid');
});
