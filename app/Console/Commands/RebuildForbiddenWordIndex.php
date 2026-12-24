<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Censor\ForbiddenWordIndexStore;
use Illuminate\Console\Command;
use Throwable;

class RebuildForbiddenWordIndex extends Command
{
    protected $signature = 'moderation:rebuild-forbidden-index';

    protected $description = 'Rebuild the shared forbidden-word publication index.';

    public function handle(ForbiddenWordIndexStore $indexStore): int
    {
        try {
            $version = $indexStore->markPending();
            $indexStore->rebuild($version);
        } catch (Throwable) {
            $this->error('The forbidden-word index could not be rebuilt. Publication remains safely unavailable while blocking is enabled.');

            return self::FAILURE;
        }

        $this->info('The forbidden-word index is ready.');

        return self::SUCCESS;
    }
}
