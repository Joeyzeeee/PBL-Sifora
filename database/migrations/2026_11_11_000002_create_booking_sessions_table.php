<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('booking_sessions')) {
            return;
        }

        $isSqlite = DB::getDriverName() === 'sqlite';

        Schema::create('booking_sessions', function (Blueprint $table) use ($isSqlite) {
            if ($isSqlite) {
                $table->uuid('id')->primary();
            } else {
                $table->uuid('id')->primary()->default(DB::raw('gen_random_uuid()'));
            }

            $table->uuid('booking_id');
            $table->unsignedInteger('session_number')->default(1);
            $table->timestampTz('start_at');
            $table->timestampTz('end_at');
            $table->string('status', 20)->default('active');
            $table->timestampsTz();

            $table->foreign('booking_id')->references('id')->on('bookings')->cascadeOnDelete();
            $table->index(['booking_id', 'start_at'], 'booking_sessions_booking_start_idx');
            $table->index(['start_at', 'end_at', 'status'], 'booking_sessions_window_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_sessions');
    }
};

