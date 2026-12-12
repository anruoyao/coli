<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class SendNotificationDigestCommand extends Command
{
    protected $signature = 'notification:send-digest';

    protected $description = 'Queue notification digests using the configured period';

    public function handle(): int
    {
        return $this->call('notifications:digest', ['--period' => config('notifications.digest.period')]);
    }
}
