<?php

use App\Database\Configs\Table;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table(Table::CENSORS, function (Blueprint $table): void {
            $table->string('scope', 16)->default('all')->after('level');
            $table->boolean('is_active')->default(true)->after('scope');
            $table->index(['scope', 'level', 'is_active'], 'censors_scope_level_is_active_index');
        });
    }

    public function down(): void
    {
        Schema::table(Table::CENSORS, function (Blueprint $table): void {
            $table->dropIndex('censors_scope_level_is_active_index');
            $table->dropColumn(['scope', 'is_active']);
        });
    }
};
