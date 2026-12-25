<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Services\Censor\ForbiddenWordArtifactStore;
use App\Services\Censor\PackedForbiddenWordMatcher;
use Illuminate\Filesystem\Filesystem;

trait UsesForbiddenWordArtifacts
{
    private function isolateForbiddenWordArtifacts(): void
    {
        $directory = sys_get_temp_dir().'/coli-forbidden-test-'.bin2hex(random_bytes(8));
        config(['moderation.forbidden_words.artifact_directory' => $directory]);
        $this->beforeApplicationDestroyed(static function () use ($directory): void {
            if (is_dir($directory)) {
                (new Filesystem)->deleteDirectory($directory);
            }
        });
    }

    /** @return array{bytes: int, sha256: string} */
    private function packForbiddenWordSnapshot(array $snapshot, int $version): array
    {
        return app(ForbiddenWordArtifactStore::class)->write(PackedForbiddenWordMatcher::compile($snapshot, $version));
    }

    private function forbiddenWordArtifactPath(array $artifact): string
    {
        return config('moderation.forbidden_words.artifact_directory').'/matcher-'.$artifact['sha256'].'.bin';
    }
}
