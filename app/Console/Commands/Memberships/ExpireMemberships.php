<?php

namespace App\Console\Commands\Memberships;

use App\Services\CreatorEconomy\CreatorEconomyService;
use Illuminate\Console\Command;

class ExpireMemberships extends Command
{
    protected $signature = 'memberships:expire';

    protected $description = 'Expire membership periods that have ended';

    public function handle(CreatorEconomyService $economy): int
    {
        $this->info('Expired '.$economy->expireMemberships().' memberships.');

        return self::SUCCESS;
    }
}
