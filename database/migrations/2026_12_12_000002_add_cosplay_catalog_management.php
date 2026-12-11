<?php

use App\Database\Configs\Table;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach ([Table::SERIES, Table::CHARACTERS] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->string('seo_title')->nullable();
                $table->string('seo_description')->nullable();
                $table->string('seo_keywords')->nullable();
                $table->unsignedInteger('featured_order')->nullable()->index();
            });
        }

        Schema::table(Table::COSPLAY_WORKS, function (Blueprint $table) {
            $table->boolean('is_flagged')->default(false)->index();
            $table->string('moderation_note', 1000)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table(Table::COSPLAY_WORKS, function (Blueprint $table) {
            $table->dropColumn(['is_flagged', 'moderation_note']);
        });
        foreach ([Table::SERIES, Table::CHARACTERS] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropColumn(['seo_title', 'seo_description', 'seo_keywords', 'featured_order']);
            });
        }
    }
};
