<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('facilities', function (Blueprint $table) {
            if (!Schema::hasColumn('facilities', 'handover_minutes')) {
                $table->unsignedInteger('handover_minutes')->nullable()->after('buffer_minutes');
            }
            if (!Schema::hasColumn('facilities', 'maintenance_duration_minutes')) {
                $table->unsignedInteger('maintenance_duration_minutes')->nullable()->after('handover_minutes');
            }
            if (!Schema::hasColumn('facilities', 'checklist_template')) {
                $table->jsonb('checklist_template')->nullable()->after('maintenance_duration_minutes');
            }
            if (!Schema::hasColumn('facilities', 'requires_technical_clearance')) {
                $table->boolean('requires_technical_clearance')->default(false)->after('checklist_template');
            }
        });

        $hasActiveWindowIndex = Schema::hasIndex('facility_blocks', 'facility_blocks_active_window_idx');

        Schema::table('facility_blocks', function (Blueprint $table) use ($hasActiveWindowIndex) {
            if (!Schema::hasColumn('facility_blocks', 'block_type')) {
                $table->string('block_type', 30)->default('manual')->after('reason');
            }
            if (!Schema::hasColumn('facility_blocks', 'maintenance_task_id')) {
                $table->uuid('maintenance_task_id')->nullable()->after('block_type');
                $table->index('maintenance_task_id', 'facility_blocks_maintenance_task_idx');
            }
            if (!Schema::hasColumn('facility_blocks', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('maintenance_task_id');
            }
            if (!Schema::hasColumn('facility_blocks', 'released_at')) {
                $table->timestampTz('released_at')->nullable()->after('is_active');
            }
            if (!Schema::hasColumn('facility_blocks', 'released_by')) {
                $table->uuid('released_by')->nullable()->after('released_at');
                $table->foreign('released_by')->references('id')->on('users')->nullOnDelete();
            }
            if (!$hasActiveWindowIndex) {
                $table->index(['facility_id', 'is_active', 'start_at', 'end_at'], 'facility_blocks_active_window_idx');
            }
        });
    }

    public function down(): void
    {
        Schema::table('facility_blocks', function (Blueprint $table) {
            if (Schema::hasColumn('facility_blocks', 'released_by')) {
                $table->dropForeign(['released_by']);
            }
            foreach (['facility_blocks_active_window_idx', 'facility_blocks_maintenance_task_idx'] as $idx) {
                try {
                    $table->dropIndex($idx);
                } catch (\Throwable) {
                }
            }
            foreach (['block_type', 'maintenance_task_id', 'is_active', 'released_at', 'released_by'] as $col) {
                if (Schema::hasColumn('facility_blocks', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('facilities', function (Blueprint $table) {
            foreach (['handover_minutes', 'maintenance_duration_minutes', 'checklist_template', 'requires_technical_clearance'] as $col) {
                if (Schema::hasColumn('facilities', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};

