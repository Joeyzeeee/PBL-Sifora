<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $isSqlite = DB::getDriverName() === 'sqlite';
        $addUuidPk = function (Blueprint $table) use ($isSqlite): void {
            if ($isSqlite) {
                $table->uuid('id')->primary();
            } else {
                $table->uuid('id')->primary()->default(DB::raw('gen_random_uuid()'));
            }
        };

        if (!Schema::hasTable('maintenance_tasks')) {
            Schema::create('maintenance_tasks', function (Blueprint $table) use ($addUuidPk) {
                $addUuidPk($table);
                $table->string('task_code', 40)->unique();
                $table->uuid('facility_id');
                $table->uuid('booking_id')->nullable();
                $table->uuid('booking_session_id')->nullable();
                $table->string('title', 180);
                $table->string('task_type', 30)->default('post_booking');
                $table->timestampTz('handover_start_at')->nullable();
                $table->timestampTz('handover_end_at')->nullable();
                $table->timestampTz('scheduled_start_at');
                $table->timestampTz('scheduled_end_at');
                $table->unsignedInteger('handover_minutes')->default(0);
                $table->unsignedInteger('duration_minutes')->default(120);
                $table->text('duration_adjustment_reason')->nullable();
                $table->string('status', 30)->default('scheduled');
                $table->string('assignment_status', 20)->default('unassigned');
                $table->boolean('requires_handover_split')->default(false);
                $table->boolean('safety_hold')->default(false);
                $table->text('notes')->nullable();
                $table->uuid('verified_by')->nullable();
                $table->timestampTz('verified_at')->nullable();
                $table->text('verification_note')->nullable();
                $table->uuid('created_by')->nullable();
                $table->timestampsTz();

                $table->foreign('facility_id')->references('id')->on('facilities')->restrictOnDelete();
                $table->foreign('booking_id')->references('id')->on('bookings')->nullOnDelete();
                $table->foreign('booking_session_id')->references('id')->on('booking_sessions')->nullOnDelete();
                $table->foreign('verified_by')->references('id')->on('users')->nullOnDelete();
                $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();

                $table->index(['facility_id', 'status', 'scheduled_end_at'], 'maintenance_tasks_facility_status_idx');
                $table->index(['booking_id', 'booking_session_id', 'task_type'], 'maintenance_tasks_booking_session_idx');
                $table->index(['assignment_status', 'status'], 'maintenance_tasks_assignment_status_idx');
            });

            if (!$isSqlite && Schema::hasColumn('facility_blocks', 'maintenance_task_id')) {
                $hasMaintenanceTaskFk = collect(Schema::getForeignKeys('facility_blocks'))
                    ->contains(fn (array $fk) => ($fk['name'] ?? null) === 'facility_blocks_maintenance_task_id_foreign'
                        || ($fk['columns'] ?? []) === ['maintenance_task_id']);

                if (!$hasMaintenanceTaskFk) {
                    Schema::table('facility_blocks', function (Blueprint $table) {
                        $table->foreign('maintenance_task_id')
                            ->references('id')
                            ->on('maintenance_tasks')
                            ->nullOnDelete();
                    });
                }
            }
        }

        if (!Schema::hasTable('maintenance_task_assignments')) {
            Schema::create('maintenance_task_assignments', function (Blueprint $table) use ($addUuidPk) {
                $addUuidPk($table);
                $table->uuid('maintenance_task_id');
                $table->uuid('maintenance_staff_id');
                $table->uuid('maintenance_shift_id')->nullable();
                $table->string('role_label', 40)->default('primary');
                $table->timestampTz('slot_start_at');
                $table->timestampTz('slot_end_at');
                $table->string('status', 20)->default('active');
                $table->uuid('assigned_by')->nullable();
                $table->uuid('replaced_by_staff_id')->nullable();
                $table->text('change_reason')->nullable();
                $table->uuid('changed_by')->nullable();
                $table->timestampTz('changed_at')->nullable();
                $table->string('access_token_hash', 64)->nullable()->unique();
                $table->timestampTz('token_expires_at')->nullable();
                $table->timestampTz('token_revoked_at')->nullable();
                $table->unsignedInteger('failed_attempts')->default(0);
                $table->timestampTz('locked_until')->nullable();
                $table->timestampsTz();

                $table->foreign('maintenance_task_id')->references('id')->on('maintenance_tasks')->cascadeOnDelete();
                $table->foreign('maintenance_staff_id')->references('id')->on('maintenance_staff')->restrictOnDelete();
                $table->foreign('maintenance_shift_id')->references('id')->on('maintenance_shifts')->nullOnDelete();
                $table->foreign('assigned_by')->references('id')->on('users')->nullOnDelete();
                $table->foreign('replaced_by_staff_id')->references('id')->on('maintenance_staff')->nullOnDelete();
                $table->foreign('changed_by')->references('id')->on('users')->nullOnDelete();

                $table->index(['maintenance_task_id', 'status'], 'mta_task_status_idx');
                $table->index(['maintenance_staff_id', 'slot_start_at', 'slot_end_at'], 'mta_staff_window_idx');
            });
        }

        if (!Schema::hasTable('maintenance_reports')) {
            Schema::create('maintenance_reports', function (Blueprint $table) use ($addUuidPk) {
                $addUuidPk($table);
                $table->uuid('maintenance_task_id');
                $table->uuid('assignment_id')->nullable();
                $table->uuid('maintenance_staff_id')->nullable();
                $table->jsonb('checklist');
                $table->string('inspection_result', 30);
                $table->text('summary_note')->nullable();
                $table->text('actions_taken')->nullable();
                $table->timestampTz('submitted_at');
                $table->string('submitted_ip', 45)->nullable();
                $table->string('review_status', 30)->default('pending_verification');
                $table->uuid('reviewed_by')->nullable();
                $table->timestampTz('reviewed_at')->nullable();
                $table->text('review_note')->nullable();
                $table->timestampsTz();

                $table->foreign('maintenance_task_id')->references('id')->on('maintenance_tasks')->cascadeOnDelete();
                $table->foreign('assignment_id')->references('id')->on('maintenance_task_assignments')->nullOnDelete();
                $table->foreign('maintenance_staff_id')->references('id')->on('maintenance_staff')->nullOnDelete();
                $table->foreign('reviewed_by')->references('id')->on('users')->nullOnDelete();

                $table->index(['maintenance_task_id', 'review_status'], 'mr_task_review_idx');
            });
        }

        if (!Schema::hasTable('maintenance_findings')) {
            Schema::create('maintenance_findings', function (Blueprint $table) use ($addUuidPk) {
                $addUuidPk($table);
                $table->uuid('maintenance_report_id');
                $table->uuid('maintenance_task_id');
                $table->string('damage_type', 100);
                $table->text('description');
                $table->string('location', 150)->nullable();
                $table->string('severity', 20)->default('low');
                $table->text('action_taken')->nullable();
                $table->text('follow_up_recommendation')->nullable();
                $table->boolean('is_safety_risk')->default(false);
                $table->string('status', 20)->default('open');
                $table->timestampsTz();

                $table->foreign('maintenance_report_id')->references('id')->on('maintenance_reports')->cascadeOnDelete();
                $table->foreign('maintenance_task_id')->references('id')->on('maintenance_tasks')->cascadeOnDelete();
                $table->index(['maintenance_task_id', 'severity', 'status'], 'mf_task_severity_idx');
            });
        }

        if (!Schema::hasTable('maintenance_report_photos')) {
            Schema::create('maintenance_report_photos', function (Blueprint $table) use ($addUuidPk) {
                $addUuidPk($table);
                $table->uuid('maintenance_report_id');
                $table->uuid('maintenance_finding_id')->nullable();
                $table->string('file_path', 255);
                $table->string('original_name', 180);
                $table->string('mime_type', 80);
                $table->unsignedBigInteger('file_size');
                $table->timestampTz('uploaded_at')->useCurrent();

                $table->foreign('maintenance_report_id')->references('id')->on('maintenance_reports')->cascadeOnDelete();
                $table->foreign('maintenance_finding_id')->references('id')->on('maintenance_findings')->nullOnDelete();
            });
        }

        if (!Schema::hasTable('maintenance_status_histories')) {
            Schema::create('maintenance_status_histories', function (Blueprint $table) use ($addUuidPk) {
                $addUuidPk($table);
                $table->uuid('maintenance_task_id');
                $table->string('old_status', 30)->nullable();
                $table->string('new_status', 30);
                $table->string('actor_type', 20)->default('system');
                $table->uuid('actor_user_id')->nullable();
                $table->uuid('actor_staff_id')->nullable();
                $table->text('note')->nullable();
                $table->timestampTz('created_at')->useCurrent();

                $table->foreign('maintenance_task_id')->references('id')->on('maintenance_tasks')->cascadeOnDelete();
                $table->foreign('actor_user_id')->references('id')->on('users')->nullOnDelete();
                $table->foreign('actor_staff_id')->references('id')->on('maintenance_staff')->nullOnDelete();
                $table->index(['maintenance_task_id', 'created_at'], 'msh_task_created_idx');
            });
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite' && Schema::hasColumn('facility_blocks', 'maintenance_task_id')) {
            Schema::table('facility_blocks', function (Blueprint $table) {
                try {
                    $table->dropForeign(['maintenance_task_id']);
                } catch (\Throwable) {
                }
            });
        }

        Schema::dropIfExists('maintenance_status_histories');
        Schema::dropIfExists('maintenance_report_photos');
        Schema::dropIfExists('maintenance_findings');
        Schema::dropIfExists('maintenance_reports');
        Schema::dropIfExists('maintenance_task_assignments');
        Schema::dropIfExists('maintenance_tasks');
    }
};
