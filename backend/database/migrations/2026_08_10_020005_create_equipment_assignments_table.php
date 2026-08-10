<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipment_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hire_job_id')->constrained('hire_jobs')->cascadeOnDelete();
            $table->foreignId('equipment_id')->constrained('equipment')->restrictOnDelete();
            $table->foreignId('operator_id')->nullable()->constrained('operators')->nullOnDelete();
            $table->timestamp('assigned_from');
            $table->timestamp('assigned_to')->nullable();
            $table->decimal('daily_rate', 10, 2)->nullable();
            $table->string('status', 32)->default('scheduled')->index();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['equipment_id', 'assigned_from', 'assigned_to'], 'equip_assign_schedule_idx');
            $table->index(['hire_job_id', 'status'], 'equip_assign_job_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment_assignments');
    }
};
