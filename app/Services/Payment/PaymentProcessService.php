<?php

namespace App\Services\Payment;

use Exception;
use App\Models\Payment;
use App\Services\Payment\Factories\PaymentHandlerFactory;
use App\Services\Payment\Interfaces\PaymentHandlerInterface;

class PaymentProcessService
{
	private Payment $paymentData;

	public function fetchPaymentData(string $referenceId, ?string $method = null): void
	{
		$paymentData = Payment::where('reference_id', $referenceId)
			->when($method !== null, fn ($query) => $query->where('payment_method', $method))->first();

		if (! $paymentData) {
			throw new Exception("Payment with reference ID {$referenceId} not found in the database.");
		}

		$this->paymentData = $paymentData;
	}

	public function getHandler(string $referenceId, ?string $method = null): PaymentHandlerInterface
	{
		$this->fetchPaymentData($referenceId, $method);

		return PaymentHandlerFactory::make($this->paymentData);
	}
}
