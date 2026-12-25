<?php

declare(strict_types=1);

namespace Tests\Feature\Censor;

use App\Enums\CensorLevel;
use App\Exceptions\ForbiddenWordIndexUnavailableException;
use App\Models\Censor;
use App\Services\Censor\ForbiddenWordIndexStore;
use App\Services\Censor\ForbiddenWordMatcher;
use App\Services\Censor\PackedForbiddenWordMatcher;
use App\Settings\ForbiddenWordSettings;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\Support\UsesForbiddenWordArtifacts;
use Tests\TestCase;

class ForbiddenWordIndexStoreTest extends TestCase
{
    use DatabaseTransactions, UsesForbiddenWordArtifacts;

    protected function setUp(): void
    {
        parent::setUp();
        config(['moderation.forbidden_words.cache_store' => 'array']);
        $this->isolateForbiddenWordArtifacts();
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

        $runtime = $store->runtimeSettings();
        self::assertIsArray($runtime['artifact']);
        self::assertSame([
            'status' => 'ready', 'enabled' => true, 'mode' => 'block', 'version' => $version,
            'settings_pending' => false,
        ], array_diff_key($runtime, ['artifact' => true]));
    }

    public function test_legacy_ready_snapshot_is_upgraded_without_changing_version_mode_or_rules(): void
    {
        $store = app(ForbiddenWordIndexStore::class);
        $version = $store->markPending(enabled: true, mode: 'block');
        $cache = Cache::store('array');
        $key = 'moderation:forbidden:snapshot:'.$version;
        $rule = ['id' => 42, 'word' => 'old-ready-rule'];
        $snapshot = ForbiddenWordMatcher::fromRules([$rule])->toSnapshot();
        $cache->forever($key, $snapshot);
        $cache->forever('moderation:forbidden:state', [
            'status' => 'ready', 'version' => $version, 'enabled' => true, 'mode' => 'block',
        ]);
        self::assertInstanceOf(ForbiddenWordMatcher::class, $store->activeMatcher()['matcher']);

        self::assertSame($version, $store->rebuild($version));
        self::assertSame($snapshot, $cache->get($key));
        self::assertSame($version, $store->readyVersion());
        self::assertSame('block', $store->runtimeSettings()['mode']);
        self::assertTrue($store->runtimeSettings()['enabled']);
        ForbiddenWordIndexStore::clearLocalCache();
        $matcher = $store->activeMatcher()['matcher'];
        self::assertInstanceOf(PackedForbiddenWordMatcher::class, $matcher);
        self::assertSame([42], $matcher->match('old-ready-rule')->ruleIds);
    }

    public function test_changed_packed_bytes_are_rejected_despite_valid_legacy_snapshot(): void
    {
        $store = app(ForbiddenWordIndexStore::class);
        $version = $store->markPending();
        $store->rebuild($version);
        $state = $store->runtimeSettings();
        $path = $this->forbiddenWordArtifactPath($state['artifact']);
        $bytes = file_get_contents($path);
        self::assertIsString($bytes);
        $changed = substr_replace($bytes, chr(ord($bytes[-1]) ^ 1), -1);
        self::assertSame(strlen($bytes), file_put_contents($path, $changed));
        self::assertIsArray(Cache::store('array')->get('moderation:forbidden:snapshot:'.$version));

        ForbiddenWordIndexStore::clearLocalCache();
        self::assertFalse($store->isReady());
        $this->expectException(ForbiddenWordIndexUnavailableException::class);
        $this->expectExceptionMessage('did not pass integrity verification');
        $store->activeMatcher($state);
    }

    public function test_loaded_matcher_is_not_reused_for_a_different_descriptor_at_the_same_version(): void
    {
        $store = app(ForbiddenWordIndexStore::class);
        $version = $store->markPending();
        $store->rebuild($version);
        self::assertInstanceOf(PackedForbiddenWordMatcher::class, $store->activeMatcher()['matcher']);

        $cache = Cache::store('array');
        $state = $cache->get('moderation:forbidden:state');
        $state['artifact']['bytes']++;
        $cache->forever('moderation:forbidden:state', $state);

        $this->expectException(ForbiddenWordIndexUnavailableException::class);
        $store->activeMatcher();
    }

    public function test_old_ready_pointer_remains_usable_across_multiple_rapid_edits(): void
    {
        $store = app(ForbiddenWordIndexStore::class);
        $first = $store->markPending();
        $rule = Censor::create([
            'word' => 'only-in-old-artifact', 'level' => CensorLevel::BANNED,
            'scope' => Censor::SCOPE_POSTS, 'is_active' => true,
        ]);
        $store->rebuild($first);
        $oldState = $store->runtimeSettings();
        $oldPath = $this->forbiddenWordArtifactPath($oldState['artifact']);
        self::assertTrue(touch($oldPath, time() - 7200));

        $rule->delete();
        $store->rebuild($store->markPending());
        $store->rebuild($store->markPending());

        self::assertFileExists($oldPath);
        self::assertSame([(int) $rule->id], $store->activeMatcher($oldState)['matcher']->match($rule->word)->ruleIds);
        self::assertFalse($store->activeMatcher()['matcher']->match($rule->word)->matched());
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

    public function test_rollback_restores_packed_ready_and_does_not_expire_its_compatibility_snapshot(): void
    {
        $store = app(ForbiddenWordIndexStore::class);
        $this->setBlockModeAndBuild();
        $before = $store->runtimeSettings();
        $snapshotKey = 'moderation:forbidden:snapshot:'.$before['version'];

        $this->rollBackDisable();

        self::assertSame($before, $store->runtimeSettings());
        $this->travel(31)->days();
        try {
            self::assertIsArray(Cache::store('array')->get($snapshotKey));
            self::assertInstanceOf(PackedForbiddenWordMatcher::class, $store->activeMatcher()['matcher']);
        } finally {
            $this->travelBack();
        }
    }

    public function test_rebuild_cannot_apply_rolled_back_settings_before_a_runtime_read(): void
    {
        $store = app(ForbiddenWordIndexStore::class);
        $this->setBlockModeAndBuild();
        $this->rollBackDisable();
        $nextVersion = $store->markPending();

        self::assertSame($nextVersion, $store->rebuild($nextVersion));
        $state = $store->runtimeSettings();
        self::assertSame('ready', $state['status']);
        self::assertSame($nextVersion, $state['version']);
        self::assertTrue($state['enabled']);
        self::assertSame('block', $state['mode']);
    }

    public function test_ready_refresh_reports_missing_compatibility_snapshot_without_changing_the_active_artifact(): void
    {
        $store = app(ForbiddenWordIndexStore::class);
        $this->setBlockModeAndBuild();
        $state = $store->runtimeSettings();
        Cache::store('array')->forget('moderation:forbidden:snapshot:'.$state['version']);

        $this->artisan('moderation:rebuild-forbidden-index', ['--refresh-ready' => true])->assertFailed();
        self::assertSame($state, $store->runtimeSettings());
        self::assertTrue($store->isReady());
    }

    private function setBlockModeAndBuild(): void
    {
        $settings = app(ForbiddenWordSettings::class);
        $settings->enabled = true;
        $settings->mode = 'block';
        $settings->save();
        $store = app(ForbiddenWordIndexStore::class);
        $store->rebuild($store->markPending(true, 'block'));
    }

    private function rollBackDisable(): void
    {
        try {
            DB::transaction(function (): void {
                $settings = app(ForbiddenWordSettings::class);
                $settings->enabled = false;
                $settings->mode = 'observe';
                $settings->save();
                app(ForbiddenWordIndexStore::class)->markPending(false, 'observe');

                throw new RuntimeException('Simulated disable rollback.');
            });
        } catch (RuntimeException $exception) {
            self::assertSame('Simulated disable rollback.', $exception->getMessage());
        }
    }
}
