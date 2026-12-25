<?php

declare(strict_types=1);

namespace App\Services\Censor;

use App\Exceptions\ForbiddenWordIndexUnavailableException;
use App\Models\Censor;
use Illuminate\Cache\RedisStore;
use Illuminate\Cache\Repository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Publishes immutable matcher artifacts and a small active-version pointer.
 * The pointer is read on every decision so long-running workers see rule edits.
 */
final class ForbiddenWordIndexStore
{
    private const STATE_KEY = 'moderation:forbidden:state';
    private const SNAPSHOT_KEY_PREFIX = 'moderation:forbidden:snapshot:';
    private const LOCK_KEY = 'moderation:forbidden:rebuild-lock';
    private const SUPERSEDED_SNAPSHOT_TTL = 30 * 86400;

    private static ?int $localVersion = null;
    private static ?array $localArtifact = null;
    private static ForbiddenWordMatcher|PackedForbiddenWordMatcher|null $localMatcher = null;

    public function __construct(private readonly ForbiddenWordArtifactStore $artifacts) {}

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
                    $previousReady = is_array($previous) ? ($previous['previous_ready'] ?? null) : null;
                    if (is_array($previous) && ($previous['status'] ?? null) === 'ready'
                        && is_numeric($previous['version'] ?? null)) {
                        $previousReady = ['version' => (int) $previous['version']]
                            + array_intersect_key($previous, ['artifact' => true]);
                    }

                    if (! $store->forever(self::STATE_KEY, [
                        'status' => 'pending',
                        'version' => $version,
                        'enabled' => $resolvedEnabled,
                        'mode' => $resolvedMode,
                        'settings_pending' => $settingsPending,
                        'previous_ready' => $previousReady,
                    ])) {
                        throw new ForbiddenWordIndexUnavailableException('The moderation state could not be marked pending.');
                    }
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
                // Always lock settings first: the pending pointer may contain
                // values from a settings transaction that subsequently rolled back.
                [$persistedEnabled, $persistedMode] = $this->readPersistedSettings();
                $versionRow = DB::table('moderation_rule_versions')->where('id', 1)->lockForUpdate()->first();
                if (! $versionRow) {
                    throw new ForbiddenWordIndexUnavailableException('The moderation rule version row is missing.');
                }

                $databaseVersion = (int) $versionRow->version;
                if ($databaseVersion !== $expectedVersion) {
                    return $databaseVersion;
                }

                return $store->lock(self::LOCK_KEY, 30)->block(10, function () use ($store, $expectedVersion, $persistedEnabled, $persistedMode): int {
                    $state = $store->get(self::STATE_KEY);
                    if (! is_array($state) || (int) ($state['version'] ?? 0) !== $expectedVersion) {
                        return is_array($state) ? (int) ($state['version'] ?? 0) : 0;
                    }

                    $wasReady = ($state['status'] ?? null) === 'ready';
                    $snapshotKey = self::SNAPSHOT_KEY_PREFIX.$expectedVersion;
                    if ($wasReady && array_key_exists('artifact', $state)) {
                        if (! $this->preserveCompatibilitySnapshot($store, $snapshotKey)) {
                            throw new ForbiddenWordIndexUnavailableException('The compatibility moderation snapshot is unavailable; rebuild a new version.');
                        }
                        try {
                            $this->loadReadyMatcher($state, reuseLocal: false);

                            return $expectedVersion;
                        } catch (Throwable) {
                            // Explicit repair: regenerate a missing or invalid artifact below.
                            $this->artifacts->retainRetired($state['artifact']);
                        }
                    }

                    // Upgrading a ready version preserves the exact rules that were
                    // already enforced. Old workers and rollbacks still read this key.
                    $snapshot = $wasReady ? $store->get($snapshotKey) : null;
                    if ($wasReady && ! is_array($snapshot)) {
                        throw new ForbiddenWordIndexUnavailableException('The ready moderation snapshot is unavailable; rebuild a new version.');
                    }
                    $snapshot ??= $this->compileSnapshot();

                    $data = PackedForbiddenWordMatcher::compile($snapshot, $expectedVersion);
                    $matcher = PackedForbiddenWordMatcher::fromArtifact($data, $expectedVersion);
                    $artifact = $this->artifacts->write($data);

                    $usePersistedSettings = (bool) ($state['settings_pending'] ?? false);
                    $enabled = ! $usePersistedSettings && is_bool($state['enabled'] ?? null) ? $state['enabled'] : $persistedEnabled;
                    $mode = ! $usePersistedSettings && in_array($state['mode'] ?? null, ['observe', 'block'], true) ? $state['mode'] : $persistedMode;

                    $compatibilityReady = $wasReady
                        ? $this->preserveCompatibilitySnapshot($store, $snapshotKey)
                        : $store->forever($snapshotKey, $snapshot);
                    if (! $compatibilityReady) {
                        throw new ForbiddenWordIndexUnavailableException('The compatibility moderation snapshot could not be published.');
                    }
                    if (! $store->forever(self::STATE_KEY, [
                        'status' => 'ready',
                        'version' => $expectedVersion,
                        'enabled' => $enabled,
                        'mode' => $mode,
                        'settings_pending' => false,
                        'artifact' => $artifact,
                    ])) {
                        throw new ForbiddenWordIndexUnavailableException('The moderation artifact pointer could not be published.');
                    }
                    self::$localVersion = $expectedVersion;
                    self::$localArtifact = $artifact;
                    self::$localMatcher = $matcher;
                    $this->retirePreviousReady($store, $state['previous_ready'] ?? null, $expectedVersion);
                    $this->artifacts->prune($artifact['sha256']);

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

    private function preserveCompatibilitySnapshot(Repository $store, string $key): bool
    {
        $backend = $store->getStore();
        if ($backend instanceof RedisStore) {
            $connection = $backend->connection();
            $key = $backend->getPrefix().$key;
            $connection->persist($key);

            return (bool) $connection->exists($key);
        }

        $snapshot = $store->get($key);

        return is_array($snapshot) && $store->forever($key, $snapshot);
    }

    private function retirePreviousReady(Repository $store, mixed $previous, int $activeVersion): void
    {
        if (! is_array($previous) || ! is_int($previous['version'] ?? null) || $previous['version'] === $activeVersion) {
            return;
        }

        if (array_key_exists('artifact', $previous)) {
            $this->artifacts->retainRetired($previous['artifact']);
        }

        try {
            $key = self::SNAPSHOT_KEY_PREFIX.$previous['version'];
            $backend = $store->getStore();
            if ($backend instanceof RedisStore) {
                $backend->connection()->expire($backend->getPrefix().$key, self::SUPERSEDED_SNAPSHOT_TTL);
            } else {
                $snapshot = $store->get($key);
                if (is_array($snapshot)) {
                    $store->put($key, $snapshot, self::SUPERSEDED_SNAPSHOT_TTL);
                }
            }
        } catch (Throwable $exception) {
            Log::warning('Could not expire a superseded moderation snapshot.', ['exception' => $exception::class]);
        }
    }

    private function compileSnapshot(): array
    {
        $rules = Censor::query()->banned()->active()->forPosts()->select('id', 'word')->orderBy('id')->toBase()->cursor()
            ->map(static fn (object $rule): array => [
                'id' => (int) $rule->id,
                'word' => (string) $rule->word,
            ]);

        return ForbiddenWordMatcher::fromRules($rules)->toSnapshot();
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

            $this->loadReadyMatcher($state, reuseLocal: false);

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

    /** @return array{status: string, enabled: bool, mode: string, version: int, settings_pending: bool, artifact?: mixed} */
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
            ] + array_intersect_key($state, ['artifact' => true]);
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
                $previous = $current['previous_ready'] ?? null;
                $metadata = is_array($previous) ? ['previous_ready' => $previous] : [];
                if ($enabled) {
                    if (is_array($previous) && ($previous['version'] ?? null) === $version) {
                        // The settings edit rolled back. Restore the exact ready
                        // pointer, never substitute its compatibility snapshot.
                        $status = 'ready';
                        $metadata = array_intersect_key($previous, ['artifact' => true]);
                    } else {
                        $status = 'pending';
                        $metadata = ['previous_ready' => $previous];
                    }
                }

                if (! $store->forever(self::STATE_KEY, [
                    'status' => $status,
                    'version' => $version,
                    'enabled' => $enabled,
                    'mode' => $mode,
                    'settings_pending' => false,
                ] + $metadata)) {
                    throw new ForbiddenWordIndexUnavailableException('The prior moderation state could not be reconciled.');
                }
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

    /**
     * Pass the ready state already read by the guard to avoid a second Redis
     * round trip and keep the settings and matcher on the same version.
     *
     * @return array{version: int, matcher: ForbiddenWordMatcher|PackedForbiddenWordMatcher}
     */
    public function activeMatcher(?array $readyState = null): array
    {
        try {
            $state = $readyState ?? $this->cache()->get(self::STATE_KEY);

            if (! is_array($state) || ($state['status'] ?? null) !== 'ready' || ! is_numeric($state['version'] ?? null)) {
                throw new ForbiddenWordIndexUnavailableException();
            }

            return ['version' => (int) $state['version'], 'matcher' => $this->loadReadyMatcher($state)];
        } catch (Throwable $exception) {
            if ($exception instanceof ForbiddenWordIndexUnavailableException) {
                throw $exception;
            }

            throw new ForbiddenWordIndexUnavailableException(previous: $exception);
        }
    }

    private function loadReadyMatcher(array $state, bool $reuseLocal = true): ForbiddenWordMatcher|PackedForbiddenWordMatcher
    {
        $version = (int) $state['version'];
        $artifact = array_key_exists('artifact', $state) ? $this->artifacts->descriptor($state['artifact']) : null;
        if ($reuseLocal && self::$localVersion === $version && self::$localArtifact === $artifact
            && self::$localMatcher !== null) {
            return self::$localMatcher;
        }

        if ($artifact !== null) {
            // A version that points to a packed artifact never falls back to a
            // Redis snapshot if the artifact itself is missing or corrupt.
            $matcher = $this->artifacts->load($version, $artifact);
        } else {
            $snapshot = $this->cache()->get(self::SNAPSHOT_KEY_PREFIX.$version);
            if (! is_array($snapshot)) {
                throw new ForbiddenWordIndexUnavailableException();
            }

            $matcher = ForbiddenWordMatcher::fromSnapshot($snapshot);
        }

        self::$localVersion = $version;
        self::$localArtifact = $artifact;

        return self::$localMatcher = $matcher;
    }

    public static function clearLocalCache(): void
    {
        self::$localVersion = null;
        self::$localArtifact = null;
        self::$localMatcher = null;
    }

    private function cache(): Repository
    {
        return Cache::store((string) config('moderation.forbidden_words.cache_store', 'redis'));
    }
}
