<?php

namespace App\Console\Commands\Commissions;

use App\Services\Commissions\CommissionService;
use Illuminate\Console\Command;

class AutoReleaseCommissions extends Command
{
    protected $signature = 'commission:auto-release';

    protected $description = 'Release delivered commission escrow orders after the seven-day review period';

    public function handle(CommissionService $commissions): int
    {
        $count = $commissions->autoReleaseDueOrders();
        $this->info("Automatically released {$count} commission orders.");

        return self::SUCCESS;
    }
}
