<?php

namespace App\Console\Commands\Payments;

use App\Services\Payment\PaymentService;
use Illuminate\Console\Command;

class ExpirePaymentIntents extends Command
{
    protected $signature = 'payments:expire-intents';

    protected $description = 'Expire pending payment intents past their deadline';

    public function handle(PaymentService $payments): int
    {
        $this->info('Expired '.$payments->expireIntents().' payment intents.');

        return self::SUCCESS;
    }
}
