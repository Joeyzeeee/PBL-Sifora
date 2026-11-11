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

        if (!Schema::hasTable('maintenance_staff')) {
            Schema::create('maintenance_staff', function (Blueprint $table) use ($addUuidPk) {
                $addUuidPk($table);
                $table->string('staff_code', 30)->unique();
                $table->string('name', 120);
                $table->string('phone', 30)->nullable()->index();
                $table->string('email', 150)->nullable();
                $table->string('specialty', 100)->nullable();
                $table->boolean('is_active')->default(true)->index();
                $table->text('notes')->nullable();
                $table->timestampsTz();
            });
        }

        if (!Schema::hasTable('maintenance_shifts')) {
            Schema::create('maintenance_shifts', function (Blueprint $table) use ($addUuidPk) {
                $addUuidPk($table);
                $table->uuid('maintenance_staff_id');
                $table->uuid('facility_id');
                $table->date('shift_date');
                $table->time('start_time');
                $table->time('end_time');
                $table->string('shift_name', 60)->nullable();
                $table->string('status', 20)->default('scheduled');
                $table->text('notes')->nullable();
                $table->uuid('created_by')->nullable();
                $table->uuid('updated_by')->nullable();
                $table->timestampsTz();

                $table->foreign('maintenance_staff_id')->references('id')->on('maintenance_staff')->cascadeOnDelete();
                $table->foreign('facility_id')->references('id')->on('facilities')->cascadeOnDelete();
                $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
                $table->foreign('updated_by')->references('id')->on('users')->nullOnDelete();

                $table->index(['facility_id', 'shift_date', 'status'], 'maintenance_shifts_facility_date_idx');
                $table->index(['maintenance_staff_id', 'shift_date', 'status'], 'maintenance_shifts_staff_date_idx');
            });
        }

        if (!Schema::hasTable('maintenance_shift_histories')) {
            Schema::create('maintenance_shift_histories', function (Blueprint $table) use ($addUuidPk) {
                $addUuidPk($table);
                $table->uuid('maintenance_shift_id');
                $table->string('action', 40);
                $table->jsonb('old_values')->nullable();
                $table->jsonb('new_values')->nullable();
                $table->text('reason')->nullable();
                $table->uuid('changed_by')->nullable();
                $table->timestampTz('created_at')->useCurrent();

                $table->foreign('maintenance_shift_id')->references('id')->on('maintenance_shifts')->cascadeOnDelete();
                $table->foreign('changed_by')->references('id')->on('users')->nullOnDelete();
                $table->index(['maintenance_shift_id', 'created_at'], 'maintenance_shift_histories_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenance_shift_histories');
        Schema::dropIfExists('maintenance_shifts');
        Schema::dropIfExists('maintenance_staff');
    }
};

