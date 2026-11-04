<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_approvals', function (Blueprint $table) {
            if (DB::getDriverName() === 'sqlite') {
                $table->uuid('id')->primary();
            } else {
                $table->uuid('id')->primary()->default(DB::raw('gen_random_uuid()'));
            }
            $table->foreignUuid('booking_id')
                  ->constrained('bookings')
                  ->cascadeOnDelete();
            $table->foreignUuid('workflow_step_id')
                  ->nullable()
                  ->constrained('approval_workflow_steps')
                  ->nullOnDelete();
            $table->foreignUuid('approver_id')
                  ->nullable()
                  ->constrained('users')
                  ->nullOnDelete();
            $table->integer('step_order');
            $table->string('role_name', 80);
            $table->string('step_name');
            $table->integer('deadline_hours')->nullable();
            $table->string('status', 30); 
            $table->text('note')->nullable();
            $table->timestampTz('assigned_at')->nullable();
            $table->timestampTz('deadline_at')->nullable();
            $table->timestampTz('decided_at')->nullable();
            $table->integer('reminder_count')->default(0);
            $table->timestampTz('last_reminded_at')->nullable();
            $table->timestampTz('escalated_at')->nullable();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_approvals');
    }
};