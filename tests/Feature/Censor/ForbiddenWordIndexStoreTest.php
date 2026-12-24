<?php

declare(strict_types=1);

namespace Tests\Feature\Censor;

use App\Enums\CensorLevel;
use App\Models\Censor;
use App\Services\Censor\ForbiddenWordIndexStore;
use App\Settings\ForbiddenWordSettings;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use RuntimeException;

class ForbiddenWordIndexStoreTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        config(['moderation.forbidden_words.cache_store' => 'array']);
        Cache::store('array')->flush();
        ForbiddenWordIndexStore::clearLocalCache();
    }

    public function test_stale_rebuild_cannot_publish_over_a_newer_rule_version(): void
    {
        $store = app(ForbiddenWordIndexStore::class);
        $firstVersion = $store->markPending();

        $rule = Censor::create([
            'word' => 'newly-added-rule',
            'level' => CensorLevel::BANNED,
            'scope' => Censor::SCOPE_POSTS,
            'is_active' => true,
        ]);
        $latestVersion = $store->markPending();

        self::assertGreaterThan($firstVersion, $latestVersion);
        self::assertSame($latestVersion, $store->rebuild($firstVersion));
        self::assertFalse($store->isReady());

        self::assertSame($latestVersion, $store->rebuild($latestVersion));
        self::assertTrue($store->isReady());
        self::assertSame([(int) $rule->id], $store->activeMatcher()['matcher']->match('newly-added-rule')->ruleIds);
    }

    public function test_settings_are_published_to_shared_state_for_long_lived_workers(): void
    {
        config(['moderation.forbidden_words.enabled' => false, 'moderation.forbidden_words.mode' => 'observe']);
        $store = app(ForbiddenWordIndexStore::class);
        $store->initializeRuntimeSettings(false, 'observe');

        $settings = app(ForbiddenWordSettings::class);
        $settings->enabled = true;
        $settings->mode = 'block';
        $settings->save();
        $version = $store->markPending(true, 'block');

        self::assertSame('pending', Cache::store('array')->get('moderation:forbidden:state')['status']);
        self::assertSame($version, $store->runtimeSettings()['version']);
        self::assertSame('pending', $store->runtimeSettings()['status']);

        $store->rebuild($version);

        self::assertSame([
            'status' => 'ready', 'enabled' => true, 'mode' => 'block', 'version' => $version,
            'settings_pending' => false,
        ], $store->runtimeSettings());
    }

    public function test_failed_settings_transition_is_reconciled_from_committed_settings(): void
    {
        config(['moderation.forbidden_words.enabled' => false, 'moderation.forbidden_words.mode' => 'block']);
        $store = app(ForbiddenWordIndexStore::class);
        $store->initializeRuntimeSettings(false, 'block');

        try {
            DB::transaction(function () use ($store): void {
                $settings = app(ForbiddenWordSettings::class);
                $settings->enabled = true;
                $settings->mode = 'block';
                $settings->save();
                $store->markPending(true, 'block');

                throw new RuntimeException('Simulated failed admin transaction.');
            });
        } catch (RuntimeException $exception) {
            self::assertSame('Simulated failed admin transaction.', $exception->getMessage());
        }

        self::assertSame(false, $store->runtimeSettings()['enabled']);
        self::assertSame('disabled', $store->runtimeSettings()['status']);
        self::assertFalse($store->runtimeSettings()['settings_pending']);
    }
}
