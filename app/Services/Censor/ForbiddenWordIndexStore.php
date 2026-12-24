<?php

declare(strict_types=1);

namespace App\Services\Censor;

use App\Enums\CensorLevel;
use App\Exceptions\ForbiddenWordIndexUnavailableException;
use App\Models\Censor;
use Illuminate\Cache\Repository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Publishes immutable matcher snapshots and a small active-version pointer.
 * The pointer is read on every decision so long-running workers see rule edits.
 */
final class ForbiddenWordIndexStore
{
    private const STATE_KEY = 'moderation:forbidden:state';
    private const SNAPSHOT_KEY_PREFIX = 'moderation:forbidden:snapshot:';
    private const LOCK_KEY = 'moderation:forbidden:rebuild-lock';

    private static ?int $localVersion = null;
    private static ?ForbiddenWordMatcher $localMatcher = null;

    public function markPending(?bool $enabled = null, ?string $mode = null): int
    {
        try {
            $store = $this->cache();

            return DB::transaction(function () use ($store, $enabled, $mode): int {
                $versionRow = DB::table('moderation_rule_versions')->where('id', 1)->lockForUpdate()->first();
                if (! $versionRow) {
                    throw new ForbiddenWordIndexUnavailableException('The moderation rule version row is missing.');
                }

                $version = (int) $versionRow->version + 1;
                DB::table('moderation_rule_versions')->where('id', 1)->update(['version' => $version]);

                $store->lock(self::LOCK_KEY, 30)->block(10, function () use ($store, $version, $enabled, $mode): void {
                    $previous = $store->get(self::STATE_KEY);
                    $resolvedEnabled = $enabled ?? (is_array($previous) && is_bool($previous['enabled'] ?? null)
                        ? $previous['enabled']
                        : (bool) config('moderation.forbidden_words.enabled', false));
                    $resolvedMode = $mode ?? (is_array($previous) && in_array($previous['mode'] ?? null, ['observe', 'block'], true)
                        ? $previous['mode']
                        : (config('moderation.forbidden_words.mode') === 'observe' ? 'observe' : 'block'));
                    $settingsPending = $enabled !== null || $mode !== null
                        ? true
                        : (bool) (is_array($previous) ? ($previous['settings_pending'] ?? false) : false);
                    if (is_array($previous) && ($previous['status'] ?? null) === 'ready'
                        && is_numeric($previous['version'] ?? null)) {
                        $previousSnapshotKey = self::SNAPSHOT_KEY_PREFIX.(int) $previous['version'];
                        $previousSnapshot = $store->get($previousSnapshotKey);
                        if (is_array($previousSnapshot)) {
                            $store->put($previousSnapshotKey, $previousSnapshot, now()->addDays(30));
                        }
                    }

                    $store->forever(self::STATE_KEY, [
                        'status' => 'pending',
                        'version' => $version,
                        'enabled' => $resolvedEnabled,
                        'mode' => $resolvedMode,
                        'settings_pending' => $settingsPending,
                    ]);
                    self::clearLocalCache();
                });

                return $version;
            });
        } catch (Throwable $exception) {
            if ($exception instanceof ForbiddenWordIndexUnavailableException) {
                throw $exception;
            }

            throw new ForbiddenWordIndexUnavailableException(previous: $exception);
        }
    }

    /**
     * Build a committed database version and publish it only if it is still current.
     * A newer edit may have marked the index pending while this rebuild waited.
     */
    public function rebuild(int $expectedVersion): int
    {
        try {
            $store = $this->cache();

            return DB::transaction(function () use ($store, $expectedVersion): int {
                $versionRow = DB::table('moderation_rule_versions')->where('id', 1)->lockForUpdate()->first();
                if (! $versionRow) {
                    throw new ForbiddenWordIndexUnavailableException('The moderation rule version row is missing.');
                }

                $databaseVersion = (int) $versionRow->version;
                if ($databaseVersion !== $expectedVersion) {
                    return $databaseVersion;
                }

                return $store->lock(self::LOCK_KEY, 30)->block(10, function () use ($store, $expectedVersion): int {
                    $state = $store->get(self::STATE_KEY);
                    if (! is_array($state) || (int) ($state['version'] ?? 0) !== $expectedVersion) {
                        return is_array($state) ? (int) ($state['version'] ?? 0) : 0;
                    }

                    if (($state['status'] ?? null) === 'ready') {
                        $activeSnapshot = $store->get(self::SNAPSHOT_KEY_PREFIX.$expectedVersion);
                        if (is_array($activeSnapshot)) {
                            try {
                                $matcher = ForbiddenWordMatcher::fromSnapshot($activeSnapshot);
                                self::$localVersion = $expectedVersion;
                                self::$localMatcher = $matcher;

                                return $expectedVersion;
                            } catch (Throwable) {
                                // A corrupt active snapshot is rebuilt below from the source rules.
                            }
                        }
                    }

                    $rules = Censor::query()
                        ->where('level', CensorLevel::BANNED->value)
                        ->whereIn('scope', ['posts', 'all'])
                        ->where('is_active', true)
                        ->orderBy('id')
                        ->get(['id', 'word'])
                        ->map(static fn (Censor $rule): array => [
                            'id' => (int) $rule->id,
                            'word' => (string) $rule->word,
                        ])
                        ->all();

                    $matcher = ForbiddenWordMatcher::fromRules($rules);
                    $snapshot = $matcher->toSnapshot();
                    // Validate the serialized shape before it can become the active snapshot.
                    ForbiddenWordMatcher::fromSnapshot($snapshot);

                    $enabled = is_array($state) && is_bool($state['enabled'] ?? null)
                        ? $state['enabled']
                        : (bool) config('moderation.forbidden_words.enabled', false);
                    $mode = is_array($state) && in_array($state['mode'] ?? null, ['observe', 'block'], true)
                        ? $state['mode']
                        : (config('moderation.forbidden_words.mode') === 'observe' ? 'observe' : 'block');

                    // The active snapshot never expires; only snapshots superseded by a
                    // later pending version receive a 30-day retention window.
                    $store->forever(self::SNAPSHOT_KEY_PREFIX.$expectedVersion, $snapshot);
                    $store->forever(self::STATE_KEY, [
                        'status' => 'ready',
                        'version' => $expectedVersion,
                        'enabled' => $enabled,
                        'mode' => $mode,
                        'settings_pending' => false,
                    ]);
                    self::$localVersion = $expectedVersion;
                    self::$localMatcher = $matcher;

                    return $expectedVersion;
                });
            });
        } catch (Throwable $exception) {
            if ($exception instanceof ForbiddenWordIndexUnavailableException) {
                throw $exception;
            }

            throw new ForbiddenWordIndexUnavailableException(previous: $exception);
        }
    }

    public function isReady(): bool
    {
        try {
            $store = $this->cache();
            $state = $store->get(self::STATE_KEY);

            if (! is_array($state)
                || ($state['status'] ?? null) !== 'ready'
                || ! is_numeric($state['version'] ?? null)) {
                return false;
            }

            $snapshot = $store->get(self::SNAPSHOT_KEY_PREFIX.(int) $state['version']);
            if (! is_array($snapshot)) {
                return false;
            }

            ForbiddenWordMatcher::fromSnapshot($snapshot);

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    public function readyVersion(): ?int
    {
        try {
            $state = $this->cache()->get(self::STATE_KEY);

            return is_array($state)
                && ($state['status'] ?? null) === 'ready'
                && is_numeric($state['version'] ?? null)
                    ? (int) $state['version']
                    : null;
        } catch (Throwable) {
            return null;
        }
    }

    /** @return array{status: string, enabled: bool, mode: string, version: int, settings_pending: bool} */
    public function runtimeSettings(): array
    {
        try {
            $state = $this->cache()->get(self::STATE_KEY);
            if (is_array($state)
                && ($state['status'] ?? null) === 'pending'
                && ($state['settings_pending'] ?? false)) {
                $this->reconcilePendingSettings();
                $state = $this->cache()->get(self::STATE_KEY);
            }

            if (! is_array($state)
                || ! in_array($state['status'] ?? null, ['disabled', 'pending', 'ready'], true)
                || ! is_bool($state['enabled'] ?? null)
                || ! in_array($state['mode'] ?? null, ['observe', 'block'], true)
                || ! is_numeric($state['version'] ?? null)
                || (($state['status'] ?? null) === 'disabled' && $state['enabled'])) {
                throw new ForbiddenWordIndexUnavailableException('The shared moderation settings are missing or invalid.');
            }

            return [
                'status' => $state['status'],
                'enabled' => $state['enabled'],
                'mode' => $state['mode'],
                'version' => (int) $state['version'],
                'settings_pending' => (bool) ($state['settings_pending'] ?? false),
            ];
        } catch (Throwable $exception) {
            if ($exception instanceof ForbiddenWordIndexUnavailableException) {
                throw $exception;
            }

            throw new ForbiddenWordIndexUnavailableException(previous: $exception);
        }
    }

    /** Seed the shared setting pointer on application boot without overwriting live state. */
    public function initializeRuntimeSettings(bool $enabled, string $mode): void
    {
        try {
            $store = $this->cache();
            $state = $store->get(self::STATE_KEY);
            if (is_array($state)
                && is_bool($state['enabled'] ?? null)
                && in_array($state['mode'] ?? null, ['observe', 'block'], true)) {
                $this->recoverPendingIndex($state);
                return;
            }

            $status = $enabled ? 'pending' : 'disabled';
            if (is_array($state) && ($state['status'] ?? null) === 'ready' && is_numeric($state['version'] ?? null)) {
                $status = 'ready';
            }
            $databaseVersion = DB::table('moderation_rule_versions')->where('id', 1)->value('version');

            $replacement = [
                'status' => $status,
                'version' => is_array($state) && is_numeric($state['version'] ?? null)
                    ? (int) $state['version']
                    : (int) ($databaseVersion ?? 0),
                'enabled' => $enabled,
                'mode' => $mode === 'observe' ? 'observe' : 'block',
                'settings_pending' => false,
            ];
            if ($store->add(self::STATE_KEY, $replacement)) {
                self::clearLocalCache();
                $this->recoverPendingIndex($replacement);
                return;
            }

            // Upgrade a pre-settings state pointer under the same lock used by rebuilds.
            $store->lock(self::LOCK_KEY, 30)->block(2, function () use ($store, $replacement): void {
                $current = $store->get(self::STATE_KEY);
                if (! is_array($current)
                    || ! is_bool($current['enabled'] ?? null)
                    || ! in_array($current['mode'] ?? null, ['observe', 'block'], true)) {
                    $store->forever(self::STATE_KEY, $replacement);
                    self::clearLocalCache();
                }
            });
            $this->recoverPendingIndex($this->runtimeSettings());
        } catch (Throwable $exception) {
            Log::warning('Unable to initialize shared forbidden-word settings.', [
                'exception' => $exception::class,
            ]);
        }
    }

    /** Rebuild an enabled pending index after cache loss or an interrupted admin save. */
    private function recoverPendingIndex(array $state): void
    {
        if (($state['status'] ?? null) === 'pending'
            && ! ($state['settings_pending'] ?? false)
            && is_numeric($state['version'] ?? null)) {
            $expectedVersion = (int) $state['version'];
            $databaseVersion = (int) DB::table('moderation_rule_versions')->where('id', 1)->value('version');
            if ($databaseVersion !== $expectedVersion) {
                $expectedVersion = $this->markPending();
            }

            $this->rebuild($expectedVersion);
        }
    }

    /** Resolve a pending setting transition after the writer committed or rolled back. */
    private function reconcilePendingSettings(): void
    {
        $store = $this->cache();

        DB::transaction(function () use ($store): void {
            // Keep DB lock ordering consistent with admin settings writes:
            // settings rows -> version row -> Redis pointer lock.
            [$enabled, $mode] = $this->readPersistedSettings();
            $versionRow = DB::table('moderation_rule_versions')->where('id', 1)->lockForUpdate()->first();
            if (! $versionRow) {
                throw new ForbiddenWordIndexUnavailableException('The moderation rule version row is missing.');
            }

            $version = (int) $versionRow->version;
            $store->lock(self::LOCK_KEY, 30)->block(10, function () use ($store, $version, $enabled, $mode): void {
                $current = $store->get(self::STATE_KEY);
                if (! is_array($current)
                    || ($current['status'] ?? null) !== 'pending'
                    || ! ($current['settings_pending'] ?? false)) {
                    return;
                }

                $status = 'disabled';
                if ($enabled) {
                    $snapshot = $store->get(self::SNAPSHOT_KEY_PREFIX.$version);
                    if (is_array($snapshot)) {
                        try {
                            ForbiddenWordMatcher::fromSnapshot($snapshot);
                            $status = 'ready';
                        } catch (Throwable) {
                            $status = 'pending';
                        }
                    } else {
                        $status = 'pending';
                    }
                }

                $store->forever(self::STATE_KEY, [
                    'status' => $status,
                    'version' => $version,
                    'enabled' => $enabled,
                    'mode' => $mode,
                    'settings_pending' => false,
                ]);
                self::clearLocalCache();
            });
        });
    }

    /** @return array{bool, string} */
    private function readPersistedSettings(): array
    {
        $payloads = DB::table('settings')
            ->where('group', 'forbidden_words')
            ->lockForUpdate()
            ->orderBy('name')
            ->pluck('payload', 'name');
        $enabled = json_decode((string) $payloads->get('enabled'), true);
        $mode = json_decode((string) $payloads->get('mode'), true);

        return [
            is_bool($enabled) ? $enabled : (bool) config('moderation.forbidden_words.enabled', false),
            in_array($mode, ['observe', 'block'], true) ? $mode : (config('moderation.forbidden_words.mode') === 'observe' ? 'observe' : 'block'),
        ];
    }

    /** @return array{version: int, matcher: ForbiddenWordMatcher} */
    public function activeMatcher(): array
    {
        try {
            $store = $this->cache();
            $state = $store->get(self::STATE_KEY);

            if (! is_array($state) || ($state['status'] ?? null) !== 'ready' || ! is_numeric($state['version'] ?? null)) {
                throw new ForbiddenWordIndexUnavailableException();
            }

            $version = (int) $state['version'];
            if (self::$localVersion === $version && self::$localMatcher instanceof ForbiddenWordMatcher) {
                return ['version' => $version, 'matcher' => self::$localMatcher];
            }

            $snapshot = $store->get(self::SNAPSHOT_KEY_PREFIX.$version);
            if (! is_array($snapshot)) {
                throw new ForbiddenWordIndexUnavailableException();
            }

            $matcher = ForbiddenWordMatcher::fromSnapshot($snapshot);
            self::$localVersion = $version;
            self::$localMatcher = $matcher;

            return ['version' => $version, 'matcher' => $matcher];
        } catch (Throwable $exception) {
            if ($exception instanceof ForbiddenWordIndexUnavailableException) {
                throw $exception;
            }

            throw new ForbiddenWordIndexUnavailableException(previous: $exception);
        }
    }

    public static function clearLocalCache(): void
    {
        self::$localVersion = null;
        self::$localMatcher = null;
    }

    private function cache(): Repository
    {
        return Cache::store((string) config('moderation.forbidden_words.cache_store', 'redis'));
    }
}
