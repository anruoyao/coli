<?php

namespace App\Http\Controllers\Payment\Webhook;

use Throwable;
use Stripe\Webhook;
use App\Models\Payment;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Services\Payment\PaymentProcessService;

class StripeWebhookController extends Controller
{
    public function handleWebhook(Request $request, PaymentProcessService $paymentProcessService)
    {
        try {
            $payload = $request->getContent();
            $sigHeader = $request->header('Stripe-Signature');
            $endpointSecret = config('payment.providers.stripe.webhook.secret');
            $tolerance = config('payment.providers.stripe.webhook.webhook_tolerance');

            $event = Webhook::constructEvent($payload, $sigHeader, $endpointSecret, $tolerance);
            $eventType = $event->type;
            $eventObject = $event->data->object;

            if ($eventType === 'checkout.session.expired') {
                $paymentProcessService->getHandler($eventObject->id, 'stripe')->handleExpiration();
            }
            elseif ($eventType === 'checkout.session.completed' || $eventType === 'checkout.session.async_payment_succeeded') {
                if (($eventObject->payment_status ?? null) !== 'paid') {
                    return;
                }
                $payment = Payment::where('payment_method', 'stripe')->where('reference_id', $eventObject->id)->first();
                if (! $payment || strtoupper((string) $eventObject->currency) !== $payment->currency
                    || (int) $eventObject->amount_total !== (int) round((float) $payment->amount * 100)) {
                    throw new \RuntimeException('Stripe deposit details do not match the stored payment.');
                }
                $paymentProcessService->getHandler($eventObject->id, 'stripe')->handleSuccess();
            }
            elseif ($eventType === 'checkout.session.async_payment_failed') {
                $paymentProcessService->getHandler($eventObject->id, 'stripe')->handleFailure();
            }
        } catch (Throwable $th) {
            payment_log($th->getMessage());
        }
    }
}
