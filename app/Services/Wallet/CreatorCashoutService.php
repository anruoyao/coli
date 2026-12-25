<?php

namespace App\Services\Wallet;

use App\Models\CreatorWithdrawal;
use App\Models\User;
use App\Enums\Wallet\TransactionDirection;
use App\Enums\Wallet\TransactionStatus;
use App\Enums\Wallet\TransactionType;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class CreatorCashoutService
{
    public function create(User $user, array $data, ?UploadedFile $qrCode): CreatorWithdrawal
    {
        $amountMinor = self::toMinor((string) $data['amount']);
        $min = (int) config('creator_wallet.minimum_minor', 1000);
        $max = (int) config('creator_wallet.maximum_minor', 5000000);
        if ($amountMinor < $min || $amountMinor > $max) {
            throw new DomainException('Withdrawal amount is outside the allowed limits.');
        }

        $wallet = $user->wallet()->first();
        if (!$wallet || strtoupper((string) $wallet->currency) !== 'CNY') {
            throw new DomainException('A CNY wallet is required for creator withdrawals.');
        }

        $qrPath = $qrCode?->store('creator-withdrawals/' . $user->id, 'local');
        if ($qrCode !== null && !is_string($qrPath)) {
            throw new DomainException('The payment QR image could not be stored securely.');
        }
        try {
            return DB::transaction(function () use ($user, $data, $amountMinor, $qrPath): CreatorWithdrawal {
                $wallet = $user->wallet()->lockForUpdate()->firstOrFail();
                if (strtoupper((string) $wallet->currency) !== 'CNY') {
                    throw new DomainException('A CNY wallet is required for creator withdrawals.');
                }
                if (self::toMinor((string) $wallet->getRawOriginal('balance')) < $amountMinor) {
                    throw new DomainException('Insufficient wallet balance.');
                }
                if (CreatorWithdrawal::query()->where('user_id', $user->id)->where('status', 'pending')->exists()) {
                    throw new DomainException('A withdrawal is already pending.');
                }
                if ($user->cashouts()->pending()->exists()) {
                    throw new DomainException('A legacy withdrawal is still pending.');
                }

                $feePercent = max(0.0, min(100.0, (float) config('creator_wallet.fee_percent', 0)));
                $feeMinor = (int) round($amountMinor * $feePercent / 100, 0, PHP_ROUND_HALF_UP);
                $withdrawal = CreatorWithdrawal::query()->create([
                    'user_id' => $user->id,
                    'amount' => self::fromMinor($amountMinor),
                    'fee' => self::fromMinor($feeMinor),
                    'to_pay' => self::fromMinor(max(0, $amountMinor - $feeMinor)),
                    'currency' => 'CNY',
                    'method' => $data['method'],
                    'wechat_account' => $data['wechat_account'] ?? null,
                    'alipay_account' => $data['alipay_account'] ?? null,
                    'alipay_real_name' => $data['alipay_real_name'] ?? null,
                    'qr_code_path' => $qrPath,
                    'status' => 'pending',
                ]);
                $transaction = $wallet->transactions()->create([
                    'amount' => self::fromMinor($amountMinor),
                    'commission' => $feePercent,
                    'currency' => 'CNY',
                    'transaction_type' => TransactionType::WITHDRAW,
                    'is_internal' => true,
                    'direction' => TransactionDirection::OUTGOING,
                    'status' => TransactionStatus::PENDING,
                    'metadata' => ['creator_withdrawal_id' => $withdrawal->id],
                ]);
                $withdrawal->forceFill(['wallet_transaction_id' => $transaction->id])->save();
                $wallet->update(['balance' => $wallet->balance->subtract(self::fromMinor($amountMinor))]);

                return $withdrawal;
            });
        } catch (Throwable $exception) {
            if ($qrPath) {
                Storage::disk('local')->delete($qrPath);
            }
            throw $exception;
        }
    }

    public function reject(CreatorWithdrawal $withdrawal, User $reviewer, string $reason): void
    {
        DB::transaction(function () use ($withdrawal, $reviewer, $reason): void {
            $withdrawal = CreatorWithdrawal::query()->findOrFail($withdrawal->id);
            $wallet = $withdrawal->user()->firstOrFail()->wallet()->lockForUpdate()->firstOrFail();
            $withdrawal = CreatorWithdrawal::query()->lockForUpdate()->findOrFail($withdrawal->id);
            abort_unless($withdrawal->status === 'pending', 409, 'The withdrawal has already been processed.');
            abort_unless($wallet->currency === $withdrawal->currency, 409, 'The wallet currency does not match the withdrawal.');
            $wallet->update(['balance' => $wallet->balance->add($withdrawal->amount)]);
            if ($withdrawal->wallet_transaction_id) {
                $withdrawal->walletTransaction()->update(['status' => TransactionStatus::FAILED]);
            }
            $withdrawal->forceFill([
                'status' => 'rejected', 'rejection_reason' => $reason,
                'reviewed_by' => $reviewer->id, 'reviewed_at' => now(),
            ])->save();
        });
    }

    public function markPaid(CreatorWithdrawal $withdrawal, User $reviewer, string $reference): void
    {
        DB::transaction(function () use ($withdrawal, $reviewer, $reference): void {
            $withdrawal = CreatorWithdrawal::query()->lockForUpdate()->findOrFail($withdrawal->id);
            abort_unless($withdrawal->status === 'pending', 409, 'The withdrawal has already been processed.');
            $withdrawal->forceFill([
                'status' => 'paid', 'reviewed_by' => $reviewer->id, 'reviewed_at' => now(),
                'paid_at' => now(), 'payment_reference' => $reference, 'recipient_verified' => true,
            ])->save();
            if ($withdrawal->wallet_transaction_id) {
                $withdrawal->walletTransaction()->update(['status' => TransactionStatus::COMPLETED]);
            }
        });
    }

    public static function toMinor(string $amount): int
    {
        if (!preg_match('/^(0|[1-9]\d{0,8})(?:\.(\d{1,2}))?$/', $amount, $matches)) {
            throw new DomainException('Amount must be a positive CNY amount with at most two decimals.');
        }
        return ((int) $matches[1] * 100) + (int) str_pad($matches[2] ?? '', 2, '0');
    }

    public static function fromMinor(int $minor): string
    {
        return intdiv($minor, 100) . '.' . str_pad((string) ($minor % 100), 2, '0', STR_PAD_LEFT);
    }
}
