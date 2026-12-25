<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Censor\ForbiddenWordIndexStore;
use Illuminate\Console\Command;
use Throwable;

class RebuildForbiddenWordIndex extends Command
{
    protected $signature = 'moderation:rebuild-forbidden-index
        {--refresh-ready : Pack or repair the current ready snapshot without changing its rules or version}';

    protected $description = 'Rebuild the shared forbidden-word publication index.';

    public function handle(ForbiddenWordIndexStore $indexStore): int
    {
        try {
            $version = $this->option('refresh-ready') ? $indexStore->readyVersion() : $indexStore->markPending();
            if ($version === null || $indexStore->rebuild($version) !== $version || ! $indexStore->isReady()) {
                $this->error('The requested moderation index version is not ready. Check the current state and retry.');

                return self::FAILURE;
            }
        } catch (Throwable) {
            $this->error('The forbidden-word index could not be rebuilt. Block mode will not publish without a valid index.');

            return self::FAILURE;
        }

        $this->info('The forbidden-word index is ready.');

        return self::SUCCESS;
    }
}
