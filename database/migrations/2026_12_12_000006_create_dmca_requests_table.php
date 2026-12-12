<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dmca_requests', function (Blueprint $table) {
            $table->id();
            $table->string('reporter_name');
            $table->string('reporter_email');
            $table->string('target_url', 2048);
            $table->foreignId('post_id')->nullable()->constrained()->nullOnDelete();
            $table->text('description');
            $table->boolean('good_faith');
            $table->enum('status', ['pending', 'accepted', 'rejected', 'takedown', 'restored'])->default('pending');
            $table->text('resolution')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dmca_requests');
    }
};
