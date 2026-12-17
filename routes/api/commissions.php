<?php

use App\Http\Controllers\Api\User\Commissions\CommissionController;
use Illuminate\Support\Facades\Route;

Route::get('/', [CommissionController::class, 'index']);
Route::get('/creators/{username}/reviews', [CommissionController::class, 'creatorReviews'])->where('username', '[A-Za-z0-9._]+');
Route::get('/{uuid}', [CommissionController::class, 'show'])->whereUuid('uuid');

Route::middleware(['auth:sanctum', 'throttle:api.wallet', 'abuse.guard'])->group(function () {
    Route::get('/publishing-options', [CommissionController::class, 'publishingOptions']);
    Route::post('/', [CommissionController::class, 'store'])->middleware('throttle:10,1');
    Route::post('/{uuid}/cancel', [CommissionController::class, 'cancelRequest'])->whereUuid('uuid');
    Route::post('/{uuid}/offers', [CommissionController::class, 'offer'])->whereUuid('uuid')->middleware('throttle:10,1');
    Route::post('/offers/{uuid}/withdraw', [CommissionController::class, 'withdrawOffer'])->whereUuid('uuid');
    Route::post('/offers/{uuid}/accept', [CommissionController::class, 'acceptOffer'])->whereUuid('uuid');
    Route::get('/dashboard', [CommissionController::class, 'dashboard']);
    Route::post('/orders/{uuid}/deliveries', [CommissionController::class, 'deliver'])->whereUuid('uuid')->middleware('throttle:10,1');
    Route::post('/orders/{uuid}/accept', [CommissionController::class, 'acceptDelivery'])->whereUuid('uuid');
    Route::post('/orders/{uuid}/disputes', [CommissionController::class, 'openDispute'])->whereUuid('uuid')->middleware('throttle:5,1');
    Route::post('/orders/{uuid}/reviews', [CommissionController::class, 'review'])->whereUuid('uuid')->middleware('throttle:5,1');
});
