<?php

namespace App\Http\Controllers\Payment\Callback;

use App\Enums\Payment\IntentStatus;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\PaymentIntent;
use App\Services\Payment\Drivers\PayPalDriver;
use App\Services\Payment\GatewayManager;
use App\Services\Payment\PaymentCaptureService;
use App\Services\Payment\PaymentProcessService;
use Illuminate\Http\Request;
use Throwable;

class PaypalCallbackController extends Controller
{
    public function handleSuccess(Request $request)
    {
        try {
            $referenceId = $request->query('token');
            if (! is_string($referenceId) || $referenceId === '') {
                return redirect()->route('user.desktop.index');
            }

            $intent = PaymentIntent::where('gateway', 'paypal')->where('reference', $referenceId)->first();
            if ($intent !== null) {
                if ($intent->status === IntentStatus::Pending && $intent->expires_at->isFuture()) {
                    $driver = app(GatewayManager::class)->driver('paypal');
                    if ($driver instanceof PayPalDriver) {
                        $driver->captureIntent($referenceId);
                    }
                }

                return redirect()->route('user.desktop.index');
            }

            if (! Payment::where('payment_method', 'paypal')->where('reference_id', $referenceId)->exists()) {
                return redirect()->route('user.desktop.index');
            }

            $paymentCaptureService = new PaymentCaptureService('paypal');
            $isCaptured = $paymentCaptureService->capturePayment($referenceId);

            if ($isCaptured) {
                $paymentProcessService = app(PaymentProcessService::class);
                $paymentProcessService->getHandler($referenceId, 'paypal')->handleSuccess();
            }

            return redirect()->route('user.desktop.index');
        } catch (Throwable $th) {
            payment_log($th->getMessage());

            return redirect()->route('user.desktop.index');
        }
    }

    public function handleCancel(Request $request)
    {
        return redirect()->route('user.desktop.index');
    }
}
