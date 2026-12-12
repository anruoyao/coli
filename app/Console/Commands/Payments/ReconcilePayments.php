<?php

namespace App\Console\Commands\Payments;

use App\Services\Payment\PaymentService;
use Illuminate\Console\Command;

class ReconcilePayments extends Command
{
    protected $signature = 'payments:reconcile {--days=7 : Number of days to check}';

    protected $description = 'Compare recent payment intents with their gateway status';

    public function handle(PaymentService $payments): int
    {
        $days = filter_var($this->option('days'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 3650]]);
        if ($days === false) {
            $this->error('Days must be between 1 and 3650.');

            return self::INVALID;
        }

        $rows = iterator_to_array($payments->reconcile($days), false);
        if ($rows === []) {
            $this->info('No payment differences found.');
        } else {
            $this->table(['Intent', 'Gateway', 'Local', 'Gateway status', 'Difference'], $rows);
        }

        return self::SUCCESS;
    }
}
