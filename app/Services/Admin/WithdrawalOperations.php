<?php

namespace App\Services\Admin;

use App\Enums\Wallet\CashoutStatus;
use App\Models\Cashout;
use App\Models\User;
use App\Services\Wallet\CashoutService;
use App\Models\CreatorWithdrawal;
use App\Services\Wallet\CreatorCashoutService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class WithdrawalOperations
{
    public function decideCreator(int $id, string $decision, User $reviewer, ?string $reason = null, ?string $reference = null): void
    {
        DB::transaction(function () use ($id, $decision, $reviewer, $reason, $reference): void {
            $withdrawal = CreatorWithdrawal::query()->findOrFail($id);
            $service = app(CreatorCashoutService::class);
            if ($decision === 'reject') {
                $service->reject($withdrawal, $reviewer, (string) $reason);
            } elseif ($decision === 'paid') {
                $service->markPaid($withdrawal, $reviewer, (string) $reference);
            } else {
                abort(422, 'Unknown withdrawal decision.');
            }

            AdminAudit::record('creator_cashouts', $decision, 'creator_withdrawal', $id, [
                'amount' => $withdrawal->amount, 'currency' => 'CNY', 'user_id' => $withdrawal->user_id,
            ]);
        });
    }

    public function creatorQrPath(int $id): string
    {
        $withdrawal = CreatorWithdrawal::query()->findOrFail($id);
        abort_unless($withdrawal->qr_code_path, 404);
        abort_unless((bool) preg_match('#^creator-withdrawals/[0-9]+/[A-Za-z0-9._-]+$#', $withdrawal->qr_code_path), 404);
        $path = Storage::disk('local')->path($withdrawal->qr_code_path);
        $realPath = realpath($path);
        $root = realpath(Storage::disk('local')->path(''));
        abort_unless($realPath && $root && is_file($realPath) && str_starts_with($realPath, $root . DIRECTORY_SEPARATOR), 404);
        return $realPath;
    }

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
