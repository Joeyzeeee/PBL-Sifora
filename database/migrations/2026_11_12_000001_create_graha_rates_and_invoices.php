<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guest_applicants', function (Blueprint $table) {
            $table->timestampTz('email_verified_at')->nullable();
            $table->string('email_verification_token_hash', 64)->nullable()->unique();
            $table->timestampTz('email_verification_expires_at')->nullable();
        });

        Schema::create('facility_daily_rates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('facility_id')->constrained('facilities')->restrictOnDelete();
            $table->decimal('daily_amount', 15, 2);
            $table->date('effective_date');
            $table->string('status', 20)->default('pending');
            $table->foreignUuid('proposed_by')->constrained('users')->restrictOnDelete();
            $table->foreignUuid('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('approved_at')->nullable();
            $table->text('note')->nullable();
            $table->timestampsTz();
            $table->index(['facility_id', 'status', 'effective_date']);
        });

        Schema::create('rental_invoices', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('invoice_number', 70)->unique();
            $table->foreignUuid('booking_id')->constrained('bookings')->restrictOnDelete();
            $table->foreignUuid('approval_id')->unique()->constrained('booking_approvals')->restrictOnDelete();
            $table->foreignUuid('facility_daily_rate_id')->constrained('facility_daily_rates')->restrictOnDelete();
            $table->foreignUuid('payment_id')->nullable()->unique()->constrained('payments')->nullOnDelete();
            $table->unsignedInteger('revision')->default(1);
            $table->decimal('daily_rate', 15, 2);
            $table->unsignedInteger('billable_days');
            $table->decimal('subtotal', 15, 2);
            $table->decimal('total', 15, 2);
            $table->char('currency', 3)->default('IDR');
            $table->string('status', 20)->default('issued');
            $table->timestampTz('issued_at');
            $table->timestampTz('due_at');
            $table->timestampTz('paid_at')->nullable();
            $table->foreignUuid('issued_by')->constrained('users')->restrictOnDelete();
            $table->string('email_status', 20)->default('pending');
            $table->timestampTz('email_sent_at')->nullable();
            $table->text('email_error')->nullable();
            $table->string('pdf_path')->nullable();
            $table->text('void_reason')->nullable();
            $table->foreignUuid('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('voided_at')->nullable();
            $table->timestampsTz();
            $table->unique(['booking_id', 'revision']);
            $table->index(['booking_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rental_invoices');
        Schema::dropIfExists('facility_daily_rates');
        Schema::table('guest_applicants', function (Blueprint $table) {
            $table->dropUnique(['email_verification_token_hash']);
            $table->dropColumn(['email_verified_at', 'email_verification_token_hash', 'email_verification_expires_at']);
        });
    }
};
