<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\User\PostRewardController;

Route::get('/creator/rewards', [PostRewardController::class, 'index'])->name('creator.rewards.index');
