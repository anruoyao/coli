<?php

use App\Http\Middleware\RecordWebhookDelivery;
use Illuminate\Support\Facades\Route;

Route::post('/payment/stripe/webhook', [App\Http\Controllers\Payment\Webhook\StripeWebhookController::class, 'handleWebhook'])->middleware(RecordWebhookDelivery::class.':stripe');
Route::post('/payment/paypal/webhook', [App\Http\Controllers\Payment\Webhook\PaypalWebhookController::class, 'handleWebhook'])->middleware(RecordWebhookDelivery::class.':paypal');
Route::post('/payment/yoo_kassa/webhook', [App\Http\Controllers\Payment\Webhook\YooKassaWebhookController::class, 'handleWebhook'])->middleware(RecordWebhookDelivery::class.':yoo_kassa');
Route::post('/payment/robokassa/webhook', [App\Http\Controllers\Payment\Webhook\RoboKassaWebhookController::class, 'handleWebhook'])->middleware(RecordWebhookDelivery::class.':robokassa');

Route::post('/webhooks/payments/{gateway}', App\Http\Controllers\Payment\Webhook\PaymentWebhookController::class)
    ->where('gateway', '[a-z0-9_-]{1,64}')->name('webhooks.payments');
