<?php

use Illuminate\Support\Facades\DB;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $this->migrator->add('forbidden_words.enabled', false);
            $this->migrator->add('forbidden_words.mode', 'block');
        });
    }

    public function down(): void
    {
        DB::table('settings')
            ->where('group', 'forbidden_words')
            ->whereIn('name', ['enabled', 'mode'])
            ->delete();
    }
};
