<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            if (DB::getDriverName() === 'sqlite') {
                $table->uuid('id')->primary();
            } else {
                $table->uuid('id')->primary()->default(DB::raw('gen_random_uuid()'));
            }

            $table->string('booking_code', 50)->unique();

            $table->foreignUuid('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignUuid('organization_id')
                ->nullable()
                ->constrained('organizations')
                ->nullOnDelete();

            $table->foreignUuid('facility_id')
                ->constrained('facilities')
                ->restrictOnDelete();

            $table->string('applicant_type', 20);
            $table->string('event_name');
            $table->text('event_description')->nullable();
            $table->text('purpose')->nullable();
            $table->integer('participant_count')->nullable();

            $table->timestampTz('start_at');
            $table->timestampTz('end_at');

            $table->string('status', 30)->default('draft');

            $table->timestampTz('submitted_at')->nullable();
            $table->timestampTz('payment_due_at')->nullable();
            $table->timestampTz('approved_at')->nullable();
            $table->timestampTz('cancelled_at')->nullable();

            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};