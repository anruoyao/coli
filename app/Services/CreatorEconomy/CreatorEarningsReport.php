<?php

namespace App\Services\CreatorEconomy;

use App\Enums\Wallet\TransactionDirection;
use App\Enums\Wallet\TransactionStatus;
use App\Enums\Wallet\TransactionType;
use App\Models\GiftTransaction;
use App\Models\Membership;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;

class CreatorEarningsReport
{
    public const HISTORY_DAYS = 30;

    private const CREDIT_SOURCES = ['gift', 'membership'];

    private const REFUND_SOURCES = ['gift_refund', 'membership_refund'];

    public function dashboard(User $creator): array
    {
        $now = now();
        $start = $this->startOfRange($now, self::HISTORY_DAYS);
        $wallet = $this->reportingWallet($creator);
        $result = [
            'wallet_currency' => $wallet?->currency,
            'timezone' => $now->getTimezone()->getName(),
            'daily' => [],
            'lifetime' => null,
            'recent_entries' => [],
        ];

        if ($wallet === null) {
            return $result;
        }

        $ledger = $this->ledger($wallet, $now);
        $daily = [];
        for ($date = $start->copy(); $date->lte($now); $date->addDay()) {
            $daily[$date->toDateString()] = ['date' => $date->toDateString()] + $this->emptyTotals();
        }
        $lifetime = $this->emptyTotals();

        // Keep at most one group per day and source; older entries only contribute to lifetime.
        $groups = (clone $ledger)
            ->selectRaw('CASE WHEN created_at >= ? THEN DATE(created_at) END AS report_day', [$start])
            ->addSelect('metadata->source as source')
            ->selectRaw('ROUND(SUM(amount) * 100) AS amount_minor')
            ->groupBy('report_day', 'source')
            ->get();

        foreach ($groups as $row) {
            $key = $row->source.'_minor';
            $minor = (int) $row->amount_minor;
            $sign = in_array($row->source, self::REFUND_SOURCES, true) ? -1 : 1;
            $lifetime[$key] += $minor;
            $lifetime['net_minor'] += $sign * $minor;
            if ($row->report_day !== null && isset($daily[$row->report_day])) {
                $daily[$row->report_day][$key] += $minor;
                $daily[$row->report_day]['net_minor'] += $sign * $minor;
            }
        }

        $recent = $this->entryQuery($ledger)->orderByDesc('created_at')->orderByDesc('id')->limit(12)->get();
        $result['daily'] = array_values($daily);
        $result['lifetime'] = $lifetime;
        $result['recent_entries'] = $this->entriesWithDetails($creator, $recent, $result['timezone'])->all();

        return $result;
    }

    public function export(User $creator, int $days): ?LazyCollection
    {
        $wallet = $this->reportingWallet($creator);
        if ($wallet === null) {
            return null;
        }

        $now = now();
        $timezone = $now->getTimezone()->getName();
        $ledger = $this->ledger($wallet, $now)->where('created_at', '>=', $this->startOfRange($now, $days));

        return $this->entryQuery($ledger)->lazyByIdDesc(200)->chunk(200)
            ->flatMap(fn (LazyCollection $batch) => $this->entriesWithDetails($creator, $batch->collect(), $timezone));
    }

    private function reportingWallet(User $creator): ?Wallet
    {
        // The first wallet is the same one credited by CreatorEconomyService.
        $wallet = $creator->wallet()->orderBy('id')->first(['id', 'currency']);

        return $wallet !== null && preg_match('/^[A-Z]{3}$/D', (string) $wallet->currency) ? $wallet : null;
    }

    private function startOfRange(Carbon $now, int $days): Carbon
    {
        return $now->copy()->startOfDay()->subDays($days - 1);
    }

    private function ledger(Wallet $wallet, Carbon $now): Builder
    {
        return DB::table('wallet_transactions')
            ->where('wallet_id', $wallet->id)
            ->where('currency', $wallet->currency)
            ->where('transaction_type', TransactionType::PAYMENT->value)
            ->where('status', TransactionStatus::COMPLETED->value)
            ->where('created_at', '<=', $now)
            ->where(function (Builder $query) {
                $query->where(function (Builder $credit) {
                    $credit->where('direction', TransactionDirection::INCOMING->value)
                        ->whereIn('metadata->source', self::CREDIT_SOURCES);
                })->orWhere(function (Builder $refund) {
                    $refund->where('direction', TransactionDirection::OUTGOING->value)
                        ->whereIn('metadata->source', self::REFUND_SOURCES);
                });
            });
    }

    private function entryQuery(Builder $ledger): Builder
    {
        return $ledger->select(['id', 'currency', 'created_at', 'metadata->source as source', 'metadata->reference_id as reference'])
            ->selectRaw('ROUND(amount * 100) AS amount_minor');
    }

    private function emptyTotals(): array
    {
        return ['gift_minor' => 0, 'membership_minor' => 0, 'gift_refund_minor' => 0, 'membership_refund_minor' => 0, 'net_minor' => 0];
    }

    private function entriesWithDetails(User $creator, Collection $rows, string $timezone): Collection
    {
        $bySource = $rows->groupBy(fn (object $row) => str_starts_with($row->source, 'gift') ? 'gift' : 'membership');
        $references = fn (string $source) => $bySource->get($source, collect())->pluck('reference')->filter()->unique()->all();

        $gifts = $bySource->has('gift') ? GiftTransaction::query()
            ->where('to_user_id', $creator->id)->whereIn('uuid', $references('gift'))
            ->with(['sender:id,username', 'gift:id,name'])->get()->keyBy('uuid') : collect();
        $memberships = $bySource->has('membership') ? Membership::query()
            ->join('payment_intents', 'payment_intents.id', '=', 'memberships.payment_intent_id')
            ->where('memberships.creator_id', $creator->id)->whereIn('payment_intents.uuid', $references('membership'))
            ->select(['memberships.*', 'payment_intents.uuid as intent_uuid', 'payment_intents.amount as intent_amount', 'payment_intents.currency as intent_currency'])
            ->with(['subscriber:id,username', 'plan:id,name'])->get()->keyBy('intent_uuid') : collect();

        return $rows->map(function (object $row) use ($gifts, $memberships, $timezone) {
            $gift = str_starts_with($row->source, 'gift');
            $refund = in_array($row->source, self::REFUND_SOURCES, true);
            $related = ($gift ? $gifts : $memberships)->get($row->reference);
            $gross = $gift ? $related?->amount_cents : $related?->intent_amount;
            $grossCurrency = $gift ? $related?->currency : $related?->intent_currency;

            return [
                'id' => (int) $row->id,
                'source' => $gift ? 'gift' : 'membership',
                'kind' => $refund ? 'refund' : 'credit',
                'currency' => $row->currency,
                'wallet_amount_minor' => ($refund ? -1 : 1) * (int) $row->amount_minor,
                'gross_amount_minor' => ! $refund && $gross !== null && $grossCurrency === $row->currency ? (int) $gross : null,
                'supporter' => $gift ? $related?->sender?->username : $related?->subscriber?->username,
                'label' => $gift ? $related?->gift?->name : $related?->plan?->name,
                'reference' => $row->reference,
                'created_at' => Carbon::parse($row->created_at, $timezone)->toIso8601String(),
            ];
        });
    }
}
