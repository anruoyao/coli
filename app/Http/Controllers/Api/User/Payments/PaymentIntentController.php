<?php

namespace App\Http\Controllers\Api\User\Payments;

use App\Http\Controllers\Controller;
use App\Http\Resources\Payments\PaymentIntentResource;
use App\Models\PaymentIntent;
use App\Services\Payment\DTO\PaymentIntentData;
use App\Services\Payment\Exceptions\GatewayNotConfiguredException;
use App\Services\Payment\Exceptions\GatewayUnavailableException;
use App\Services\Payment\Exceptions\PaymentOperationException;
use App\Services\Payment\Exceptions\UnsupportedGatewayException;
use App\Services\Payment\GatewayManager;
use App\Services\Payment\MinorAmount;
use App\Services\Payment\PaymentService;
use App\Traits\Http\Api\SupportsApiResponses;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PaymentIntentController extends Controller
{
    use SupportsApiResponses;

    public function store(Request $request, PaymentService $payments): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'amount' => ['required', 'integer', 'min:1', 'max:'.MinorAmount::WALLET_MAX],
            'currency' => ['required', 'in:CNY'],
            'gateway' => ['nullable', 'string', 'max:64'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);
        if ($validator->fails()) {
            $this->throwValidationError($validator);
        }
        $input = $validator->validated();
        $amount = (int) $input['amount'];
        $minimum = config('wallet.deposit.min_amount');
        $maximum = config('wallet.deposit.max_amount');
        $decimalAmount = MinorAmount::decimal($amount);
        if (($minimum !== null && bccomp($decimalAmount, (string) $minimum, 2) < 0)
            || ($maximum !== null && bccomp($decimalAmount, (string) $maximum, 2) > 0)) {
            return $this->responseValidationError(['message' => 'Amount is outside the wallet deposit limits.']);
        }

        try {
            $intent = $payments->createIntent($request->user(), new PaymentIntentData($amount, $input['currency'],
                $input['description'] ?? ''), $input['gateway'] ?? null);
        } catch (UnsupportedGatewayException $e) {
            return $this->responseError(['message' => $e->getMessage()], 400);
        } catch (GatewayNotConfiguredException|GatewayUnavailableException $e) {
            return $this->responseError(['message' => $e->getMessage()], 503);
        } catch (PaymentOperationException $e) {
            return $this->responseValidationError(['message' => $e->getMessage()]);
        }

        return $this->responseSuccess(['data' => new PaymentIntentResource($intent)], 201);
    }

    public function show(Request $request, string $uuid): JsonResponse
    {
        $intent = $this->ownedIntent($request, $uuid);

        return ($intent ? $this->responseSuccess(['data' => new PaymentIntentResource($intent)]) : $this->responseNotFoundError())
            ->header('Cache-Control', 'private, no-store');
    }

    public function cancel(Request $request, string $uuid, PaymentService $payments): JsonResponse
    {
        $intent = $this->ownedIntent($request, $uuid);
        if ($intent === null) {
            return $this->responseNotFoundError();
        }
        try {
            return $this->responseSuccess(['data' => new PaymentIntentResource($payments->cancel($intent))]);
        } catch (PaymentOperationException $e) {
            return $this->responseError(['message' => $e->getMessage()], 409);
        } catch (GatewayUnavailableException $e) {
            return $this->responseError(['message' => $e->getMessage()], 503);
        }
    }

    public function methods(Request $request, GatewayManager $gateways): JsonResponse
    {
        $methods = [];
        $walletCurrency = $request->user()->wallet()->orderBy('id')->value('currency');
        $default = $gateways->defaultName();
        foreach ($gateways->capabilities() as $name => $capabilities) {
            if ($walletCurrency === 'CNY' && $capabilities->configured && in_array('CNY', $capabilities->currencies, true)) {
                $methods[] = ['gateway' => $name, 'currencies' => ['CNY'], 'default' => $name === $default];
            }
        }

        return $this->responseSuccess(['data' => $methods]);
    }

    private function ownedIntent(Request $request, string $uuid): ?PaymentIntent
    {
        return PaymentIntent::where('user_id', $request->user()->id)->where('uuid', $uuid)->first();
    }
}
