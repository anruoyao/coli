<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE collections MODIFY visibility ENUM('public', 'unlisted', 'private', 'paid', 'members_only') NOT NULL DEFAULT 'private'");
        }
    }

    public function down(): void
    {
        if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE collections MODIFY visibility ENUM('public', 'unlisted', 'private', 'paid') NOT NULL DEFAULT 'private'");
        }
    }
};
