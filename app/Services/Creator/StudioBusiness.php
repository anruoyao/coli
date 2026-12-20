<?php

namespace App\Services\Creator;

use App\Enums\Ad\AdStatus;
use App\Enums\Job\JobStatus;
use App\Enums\Product\ProductStatus;
use App\Models\User;
use BackedEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudioBusiness
{
    public function enabled(): bool
    {
        return (bool) config('features.business_accounts.enabled');
    }

    public function overview(User $user): array
    {
        if (! $this->enabled()) {
            return ['enabled' => false, 'account' => null, 'settings_href' => null, 'tools' => []];
        }

        $account = $user->businessAccount()->first(['name', 'verified', 'is_reviewed', 'updated_at']);
        $tools = [];
        if (config('features.ads.enabled')) {
            $tools[] = $this->managedTool('ads', $user->advertising(),
                [AdStatus::PUBLISHED, AdStatus::PAUSED, AdStatus::COMPLETED], AdStatus::PUBLISHED);
        }
        if (config('features.marketplace.enabled')) {
            $tools[] = $this->managedTool('market', $user->products(),
                [ProductStatus::ACTIVE, ProductStatus::INACTIVE], ProductStatus::ACTIVE);
        }
        if (config('features.jobs.enabled')) {
            $tools[] = $this->managedTool('jobs', $user->jobListings(),
                [JobStatus::ACTIVE, JobStatus::INACTIVE], JobStatus::ACTIVE);
        }
        if (config('features.wallet.enabled')) {
            $tools[] = $this->tool('wallet', 'business.wallet.index');
        }
        $tools[] = $this->tool('notifications', 'business.notifications.index');
        // Imported/older accounts may not have a business row yet. The existing
        // settings editor can onboard them without creating anything on a GET.
        $tools[] = $this->tool('settings', 'business.settings.index');

        return [
            'enabled' => true,
            'account' => $account ? [
                'name' => $account->name,
                'status' => match (true) {
                    $account->verified => 'verified',
                    $account->updated_at !== null && ! $account->is_reviewed => 'pending',
                    default => 'unverified',
                },
            ] : null,
            'settings_href' => route('business.settings.index', absolute: false),
            'tools' => $tools,
        ];
    }

    private function managedTool(string $key, HasMany $owned, array $statuses, BackedEnum $active): array
    {
        $owned->whereIn('status', $statuses);
        $counts = (clone $owned)->getQuery()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return $this->tool($key, "business.{$key}.index", "business.{$key}.create", [
            'total' => (int) $counts->sum(),
            'active' => (int) $counts->get($active->value),
        ], $owned->latest('id')->limit(3)->get(['id', 'title', 'status'])->map(fn (Model $item) => [
            'id' => $item->id,
            'title' => (string) $item->title,
            'status' => $item->status->value,
            'href' => route("business.{$key}.show", [$item->id], absolute: false),
        ])->all());
    }

    private function tool(string $key, string $route, ?string $create = null, ?array $counts = null, array $recent = []): array
    {
        return [
            'key' => $key,
            'href' => route($route, absolute: false),
            'create_href' => $create ? route($create, absolute: false) : null,
            'counts' => $counts,
            'recent' => $recent,
        ];
    }
}
