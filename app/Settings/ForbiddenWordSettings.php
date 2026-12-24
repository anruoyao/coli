<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class ForbiddenWordSettings extends Settings
{
    public bool $enabled;

    public string $mode;

    public static function group(): string
    {
        return 'forbidden_words';
    }

    public static function defaults(): array
    {
        return [
            'enabled' => false,
            'mode' => 'block',
        ];
    }
}
