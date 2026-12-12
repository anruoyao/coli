<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class GenerateWebPushVapidCommand extends Command
{
    protected $signature = 'webpush:vapid';

    protected $description = 'Generate VAPID keys for Web Push';

    public function handle(): int
    {
        $key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
        $details = $key ? openssl_pkey_get_details($key) : false;
        if (! $details) {
            $this->error('Could not generate P-256 VAPID keys.');

            return self::FAILURE;
        }

        $encode = fn (string $value) => rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
        $this->line('WEBPUSH_PUBLIC_KEY='.$encode("\x04".$details['ec']['x'].$details['ec']['y']));
        $this->line('WEBPUSH_PRIVATE_KEY='.$encode($details['ec']['d']));
        $this->line('WEBPUSH_SUBJECT=mailto:admin@mariawk.cn');

        return self::SUCCESS;
    }
}
