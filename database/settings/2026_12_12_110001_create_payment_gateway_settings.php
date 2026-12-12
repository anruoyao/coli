<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('payments.default_gateway', null);
    }

    public function down(): void
    {
        $this->migrator->delete('payments.default_gateway');
    }
};
