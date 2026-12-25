<?php

use App\Http\Controllers\Api\User\CreatorWalletController;
use Illuminate\Support\Facades\Route;

Route::get('/creator/wallet', [CreatorWalletController::class, 'index']);
Route::post('/creator/wallet/withdrawals', [CreatorWalletController::class, 'store']);
