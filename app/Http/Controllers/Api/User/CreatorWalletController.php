<?php

namespace App\Http\Controllers\Api\User;

use App\Http\Controllers\Controller;
use App\Http\Resources\CreatorEconomy\CreatorWithdrawalResource;
use App\Models\CreatorWithdrawal;
use App\Services\Wallet\CreatorCashoutService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class CreatorWalletController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorizeCreator($request);
        $user = $request->user();
        $wallet = $user->wallet;
        $currency = strtoupper((string) ($wallet?->currency ?? 'CNY'));
        $canWithdraw = $wallet !== null && $currency === 'CNY';
        $balance = $wallet?->balance->getAmount() ?? '0.00';
        $withdrawals = CreatorWithdrawal::query()->where('user_id', $user->id)->latest()->paginate(10);
        $transactions = $wallet?->transactions()->latest()->limit(20)->get() ?? collect();
        $legacyWithdrawals = $user->cashouts()->latest()->limit(20)->get();

        return response()->json([
            'status' => 'success', 'data' => [
                'currency' => $currency, 'balance' => number_format((float) $balance, 2, '.', ''),
                'withdrawal' => [
                    'available' => $canWithdraw && (bool) config('creator_wallet.enabled', true),
                    'unavailable_reason' => !$wallet ? 'wallet_missing' : ($currency !== 'CNY' ? 'legacy_wallet_currency' : null),
                    'minimum' => CreatorCashoutService::fromMinor((int) config('creator_wallet.minimum_minor', 1000)),
                    'maximum' => CreatorCashoutService::fromMinor((int) config('creator_wallet.maximum_minor', 5000000)),
                    'fee_percent' => (float) config('creator_wallet.fee_percent', 0),
                    'methods' => [
                        ['id' => 'wechat_qr', 'label' => '微信收款码'],
                        ['id' => 'alipay_qr', 'label' => '支付宝收款码'],
                        ['id' => 'alipay_account', 'label' => '支付宝账号'],
                    ],
                ],
                'withdrawals' => CreatorWithdrawalResource::collection($withdrawals->items())->resolve(),
                'transactions' => $transactions->map(fn ($transaction): array => [
                    'id' => $transaction->id, 'amount' => (string) $transaction->amount,
                    'currency' => (string) $transaction->currency, 'type' => $transaction->transaction_type,
                    'direction' => $transaction->direction, 'status' => $transaction->status,
                    'created_at' => $transaction->created_at ? Carbon::parse($transaction->created_at->getTimestamp())->toIso8601String() : null,
                ])->all(),
                'legacy_withdrawals' => $legacyWithdrawals->map(fn ($item): array => [
                    'id' => $item->id, 'amount' => (string) $item->amount, 'to_pay' => (string) $item->to_pay,
                    'currency' => (string) $item->currency, 'method' => (string) $item->payment_method,
                    'status' => $item->status->value, 'legacy' => true,
                    'created_at' => Carbon::parse($item->created_at->getTimestamp())->toIso8601String(),
                ])->all(),
            ], 'meta' => ['withdrawals' => [
                'current_page' => $withdrawals->currentPage(), 'last_page' => $withdrawals->lastPage(),
                'total' => $withdrawals->total(), 'per_page' => $withdrawals->perPage(),
            ]],
        ])->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request, CreatorCashoutService $service): JsonResponse
    {
        $this->authorizeCreator($request);
        $data = $request->validate([
            'amount' => ['required', 'string', 'regex:/^(0|[1-9]\d{0,8})(?:\.\d{1,2})?$/'],
            'method' => ['required', Rule::in(['wechat_qr', 'alipay_qr', 'alipay_account'])],
            'wechat_account' => ['exclude_unless:method,wechat_qr', 'required', 'string', 'max:190'],
            'alipay_account' => ['exclude_unless:method,alipay_account', 'required', 'string', 'max:190'],
            'alipay_real_name' => ['exclude_unless:method,alipay_account', 'required', 'string', 'max:100'],
            'qr_code' => ['exclude_if:method,alipay_account', 'required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:min_width=128,min_height=128,max_width=4096,max_height=4096'],
        ]);
        try {
            $withdrawal = $service->create($request->user(), $data, $data['qr_code'] ?? null);
        } catch (DomainException $exception) {
            return response()->json(['status' => 'error', 'message' => $exception->getMessage()], 422);
        }
        return response()->json(['status' => 'success', 'data' => (new CreatorWithdrawalResource($withdrawal))->resolve()], 201)
            ->header('Cache-Control', 'private, no-store');
    }

    private function authorizeCreator(Request $request): void
    {
        abort_unless(config('creator_wallet.enabled', true), 404);
        abort_unless($request->user()?->isAuthor(), 403, 'Creator access is required.');
    }
}
