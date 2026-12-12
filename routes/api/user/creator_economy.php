<?php

use App\Http\Controllers\Api\User\CreatorEconomy\CreatorEconomyController;
use Illuminate\Support\Facades\Route;

Route::get('/creators/{username}/plans', [CreatorEconomyController::class, 'plans'])
    ->where('username', '[A-Za-z0-9._]+');
Route::get('/gifts', [CreatorEconomyController::class, 'gifts']);
Route::get('/posts/{post}/gifts', [CreatorEconomyController::class, 'postGifts'])->whereNumber('post');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/creator/analytics', [App\Http\Controllers\Api\User\CreatorAnalyticsController::class, 'index']);
    Route::get('/creator/analytics/export', [App\Http\Controllers\Api\User\CreatorAnalyticsController::class, 'export']);
    Route::get('/creator/earnings', [CreatorEconomyController::class, 'earnings']);
    Route::get('/creator/earnings/export', [CreatorEconomyController::class, 'earningsCsv']);
    Route::get('/creator/plans', function (Illuminate\Http\Request $request) {
        return response()->json(['status' => 'success', 'data' => \App\Http\Resources\CreatorEconomy\PlanResource::collection(
            $request->user()->membershipPlans()->orderBy('price_cents')->get()
        )]);
    });
    Route::post('/creator/plans', [CreatorEconomyController::class, 'storePlan']);
    Route::patch('/creator/plans/{plan}', [CreatorEconomyController::class, 'updatePlan'])->whereNumber('plan');
    Route::delete('/creator/plans/{plan}', [CreatorEconomyController::class, 'destroyPlan'])->whereNumber('plan');
    Route::post('/creators/{username}/subscribe', [CreatorEconomyController::class, 'subscribe'])
        ->where('username', '[A-Za-z0-9._]+');
    Route::get('/memberships', [CreatorEconomyController::class, 'memberships']);
    Route::post('/memberships/{membership}/cancel', [CreatorEconomyController::class, 'cancelMembership'])->whereNumber('membership');
    Route::post('/memberships/{membership}/resume', [CreatorEconomyController::class, 'resumeMembership'])->whereNumber('membership');
    Route::get('/creator/subscribers', [CreatorEconomyController::class, 'subscribers']);
    Route::post('/posts/{post}/gifts', [CreatorEconomyController::class, 'sendGift'])->whereNumber('post');
    Route::get('/gifts/received', [CreatorEconomyController::class, 'receivedGifts']);
    Route::get('/gifts/sent', [CreatorEconomyController::class, 'sentGifts']);
});
