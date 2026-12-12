<?php

namespace App\Settings\Acquiring;

use Spatie\LaravelSettings\Settings;

class GatewaySettings extends Settings
{
    public ?string $default_gateway = null;

    public static function group(): string
    {
        return 'payments';
    }
}
