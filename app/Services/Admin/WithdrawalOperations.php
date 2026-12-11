<?php

namespace App\Services\Admin;

use App\Enums\Wallet\CashoutStatus;
use App\Models\Cashout;
use App\Models\User;
use App\Services\Wallet\CashoutService;

class WithdrawalOperations
{
    public function decide(int $id, string $decision): void
    {
        $userId = Cashout::findOrFail($id)->user_id;
        $user = User::findOrFail($userId);
        // Cashout creation locks the wallet first. Keep that order when refunding.
        $user->wallet()->lockForUpdate()->first();
        $cashout = Cashout::lockForUpdate()->findOrFail($id);
        $before = $cashout->status;
        abort_if($decision !== 'delete' && $before !== CashoutStatus::PENDING, 409, 'The withdrawal has already been processed.');
        $service = new CashoutService($user);
        if ($before === CashoutStatus::PENDING && in_array($decision, ['reject', 'delete'], true)) {
            $service->returnAmountToWallet((float) $cashout->amount);
        }
        match ($decision) {
            'reject' => $service->rejectCashout($id),
            'paid' => $service->markAsPaid($id),
            'delete' => $cashout->delete(),
        };
        AdminAudit::record('cashouts', $decision, 'cashout', $id, [
            'before' => $before->value, 'user_id' => $cashout->user_id,
            'amount' => $cashout->amount, 'currency' => $cashout->currency,
        ]);
    }
}
