<?php

namespace App\Http\Controllers\Payment\Webhook;

use App\Http\Controllers\Controller;
use App\Services\Payment\Exceptions\GatewayNotConfiguredException;
use App\Services\Payment\Exceptions\GatewayUnavailableException;
use App\Services\Payment\Exceptions\InvalidWebhookException;
use App\Services\Payment\Exceptions\UnsupportedGatewayException;
use App\Services\Payment\GatewayManager;
use App\Services\Payment\PaymentService;
use App\Traits\Http\Api\SupportsApiResponses;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentWebhookController extends Controller
{
    use SupportsApiResponses;

    public function __invoke(Request $request, string $gateway, GatewayManager $gateways, PaymentService $payments): JsonResponse
    {
        try {
            $event = $gateways->driver($gateway)->verifyWebhook($request);
            $record = $payments->confirmByWebhook($gateway, $event);
        } catch (InvalidWebhookException|UnsupportedGatewayException $e) {
            return $this->responseError(['message' => $e->getMessage()], 400);
        } catch (GatewayNotConfiguredException|GatewayUnavailableException $e) {
            return $this->responseError(['message' => $e->getMessage()], 503);
        } catch (HttpClientException $e) {
            return $this->responseError(['message' => 'Webhook verification is temporarily unavailable.'], 503);
        }

        return $this->responseSuccess(['data' => ['event_status' => $record->status]]);
    }
}
