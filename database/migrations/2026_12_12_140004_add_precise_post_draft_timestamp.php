<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('post_drafts', function (Blueprint $table) {
            $table->string('client_updated_at_precise', 40)->nullable()->after('client_updated_at');
        });
    }

    public function down(): void
    {
        Schema::table('post_drafts', function (Blueprint $table) {
            $table->dropColumn('client_updated_at_precise');
        });
    }
};
