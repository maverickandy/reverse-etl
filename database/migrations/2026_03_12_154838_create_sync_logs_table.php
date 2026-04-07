<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('sync_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->onDelete('cascade');
            $table->foreignId('sync_run_id')->constrained()->onDelete('cascade');
            $table->string('level', 50); // info, warning, error
            $table->text('message');
            $table->jsonb('context')->default('{}'); // additional metadata
            $table->timestamp('created_at')->useCurrent();

            // Indexes
            $table->index('tenant_id');
            $table->index('sync_run_id');
            $table->index('level');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sync_logs');
    }
};
