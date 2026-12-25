<?php

declare(strict_types=1);

namespace App\Services\Censor;

use App\Exceptions\ForbiddenWordIndexUnavailableException;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Local, content-addressed storage for data-only matcher artifacts. */
final class ForbiddenWordArtifactStore
{
    private const RETIRED_GRACE_SECONDS = 3600;

    /** @return array{bytes: int, sha256: string} */
    public function write(string $data): array
    {
        $bytes = strlen($data);
        if ($bytes === 0 || $bytes > PackedForbiddenWordMatcher::MAX_ARTIFACT_BYTES) {
            throw new ForbiddenWordIndexUnavailableException('The moderation artifact size is invalid.');
        }

        $digest = $this->digest($data);
        $directory = $this->directory();
        if (! is_dir($directory) && ! @mkdir($directory, 0750, true) && ! is_dir($directory)) {
            throw new ForbiddenWordIndexUnavailableException('The moderation artifact directory is unavailable.');
        }

        // tempnam creates a private file; rename publishes only a complete artifact.
        $temporary = tempnam($directory, '.matcher-');
        if ($temporary === false) {
            throw new ForbiddenWordIndexUnavailableException('The moderation artifact could not be staged.');
        }

        try {
            if (dirname($temporary) !== realpath($directory)
                || file_put_contents($temporary, $data) !== $bytes
                || ! chmod($temporary, 0640)
                || ! rename($temporary, $this->path($digest))) {
                throw new ForbiddenWordIndexUnavailableException('The moderation artifact could not be written.');
            }
        } finally {
            if (is_file($temporary)) {
                unlink($temporary);
            }
        }

        return ['bytes' => $bytes, 'sha256' => $digest];
    }

    /** @return array{bytes: int, sha256: string} */
    public function descriptor(mixed $metadata): array
    {
        if (! is_array($metadata)
            || ! is_int($metadata['bytes'] ?? null)
            || $metadata['bytes'] <= 0
            || $metadata['bytes'] > PackedForbiddenWordMatcher::MAX_ARTIFACT_BYTES
            || ! is_string($metadata['sha256'] ?? null)
            || preg_match('/\A[a-f0-9]{64}\z/', $metadata['sha256']) !== 1) {
            throw new ForbiddenWordIndexUnavailableException('The moderation artifact descriptor is invalid.');
        }

        return ['bytes' => $metadata['bytes'], 'sha256' => $metadata['sha256']];
    }

    /** @param array{bytes: int, sha256: string} $metadata Already validated by descriptor(). */
    public function load(int $version, array $metadata): PackedForbiddenWordMatcher
    {
        $path = $this->path($metadata['sha256']);
        if (! is_file($path)) {
            throw new ForbiddenWordIndexUnavailableException('The moderation artifact is unavailable.');
        }

        // Read at most the expected length plus one, and verify the exact bytes
        // then handed to the parser. No file from storage is executed.
        $data = file_get_contents($path, length: $metadata['bytes'] + 1);
        if ($data === false || strlen($data) !== $metadata['bytes']
            || ! hash_equals($metadata['sha256'], $this->digest($data))) {
            throw new ForbiddenWordIndexUnavailableException('The moderation artifact did not pass integrity verification.');
        }

        return PackedForbiddenWordMatcher::fromArtifact($data, $version);
    }

    /** Start the grace period when a ready pointer is retired, not when it was built. */
    public function retainRetired(mixed $metadata): void
    {
        try {
            $path = $this->path($this->descriptor($metadata)['sha256']);
            if (is_file($path) && ! touch($path.'.retired')) {
                Log::warning('Could not preserve a retired moderation artifact.');
            }
        } catch (Throwable $exception) {
            Log::warning('Could not preserve a retired moderation artifact.', ['exception' => $exception::class]);
        }
    }

    public function prune(string $activeDigest): void
    {
        try {
            $cutoff = time() - self::RETIRED_GRACE_SECONDS;
            $markers = glob($this->directory().'/matcher-*.bin.retired') ?: [];
            foreach ($markers as $marker) {
                $path = substr($marker, 0, -strlen('.retired'));
                $name = basename($path);
                if ($name === 'matcher-'.$activeDigest.'.bin'
                    || preg_match('/\Amatcher-[a-f0-9]{64}\.bin\z/', $name) !== 1) {
                    continue;
                }

                clearstatcache(true, $marker);
                $retiredAt = filemtime($marker);
                if ($retiredAt !== false && $retiredAt < $cutoff) {
                    if ((is_file($path) && ! unlink($path)) || ! unlink($marker)) {
                        Log::warning('Could not prune a retired moderation artifact.');
                    }
                }
            }
        } catch (Throwable $exception) {
            // Cleanup is best-effort, after the new artifact and pointer are committed.
            Log::warning('Could not prune retired moderation artifacts.', ['exception' => $exception::class]);
        }
    }

    private function digest(string $data): string
    {
        $digest = openssl_digest($data, 'sha256');
        if ($digest === false) {
            throw new ForbiddenWordIndexUnavailableException('The moderation artifact digest could not be calculated.');
        }

        return $digest;
    }

    private function path(string $digest): string
    {
        return $this->directory().'/matcher-'.$digest.'.bin';
    }

    private function directory(): string
    {
        return config('moderation.forbidden_words.artifact_directory')
            ?? storage_path('framework/cache/forbidden-word-matchers/'.app()->environment());
    }
}
