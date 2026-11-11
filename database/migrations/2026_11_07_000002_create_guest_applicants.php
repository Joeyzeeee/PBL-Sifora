<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->foreignUuid('user_id')->nullable()->change();
        });

        Schema::create('guest_applicants', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('booking_id')->unique()->constrained('bookings')->cascadeOnDelete();
            $table->string('name');
            $table->string('email');
            $table->string('phone', 30);
            $table->string('identity_type', 30);
            $table->text('identity_number');
            $table->string('institution_name');
            $table->text('address')->nullable();
            $table->string('tracking_token_hash', 64)->unique();
            $table->uuid('submission_key')->unique();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        if (DB::table('bookings')->whereNull('user_id')->exists()) {
            throw new \RuntimeException('Rollback guest booking memerlukan pemindahan atau penghapusan data guest secara eksplisit.');
        }
        Schema::dropIfExists('guest_applicants');
        Schema::table('bookings', function (Blueprint $table): void {
            $table->foreignUuid('user_id')->nullable(false)->change();
        });
    }
};
