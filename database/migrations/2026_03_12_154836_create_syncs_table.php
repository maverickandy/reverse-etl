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
        Schema::create('syncs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->onDelete('cascade');
            $table->foreignId('model_id')->constrained()->onDelete('cascade');
            $table->foreignId('destination_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->string('sync_mode', 50); // insert, upsert, update
            $table->string('schedule_type', 50)->default('manual'); // manual, hourly, daily, weekly
            $table->jsonb('schedule_config')->default('{}'); // cron expression, specific time, etc.
            $table->jsonb('field_mappings'); // {source_field: destination_field}
            $table->string('status', 50)->default('active'); // active, paused, inactive
            $table->timestamp('last_run_at')->nullable();
            $table->timestamp('next_run_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Indexes
            $table->index('tenant_id');
            $table->index('model_id');
            $table->index('destination_id');
            $table->index(['next_run_at', 'status']); // For finding syncs to run
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('syncs');
    }
};
