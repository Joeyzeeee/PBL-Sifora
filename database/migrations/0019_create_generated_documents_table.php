<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('generated_documents', function (Blueprint $table) {
            if (DB::getDriverName() === 'sqlite') {
                $table->uuid('id')->primary();
            } else {
                $table->uuid('id')->primary()->default(DB::raw('gen_random_uuid()'));
            }

            $table->foreignUuid('booking_id')
                  ->constrained('bookings')
                  ->restrictOnDelete();

            $table->string('document_number', 100)->unique();
            $table->string('document_type', 50);
            $table->string('file_path');

            $table->string('verification_token_hash', 64)->unique();

            $table->foreignUuid('generated_by')
                  ->nullable()
                  ->constrained('users')
                  ->nullOnDelete();

            $table->timestampTz('generated_at');
            $table->timestampTz('revoked_at')->nullable();

            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('generated_documents');
    }
};