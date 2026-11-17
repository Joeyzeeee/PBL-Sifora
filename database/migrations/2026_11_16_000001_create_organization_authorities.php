<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organization_members', function (Blueprint $table): void {
            $table->timestampTz('joined_at')->nullable();
            $table->timestampTz('ended_at')->nullable();
        });
        Schema::create('organization_terms', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')->constrained('organizations')->restrictOnDelete();
            $table->string('label', 100);
            $table->date('starts_on');
            $table->date('ends_on');
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();
            $table->index(['organization_id', 'starts_on', 'ends_on']);
        });

        Schema::create('organization_positions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')->nullable()->constrained('organizations')->restrictOnDelete();
            $table->foreignUuid('organization_term_id')->nullable()->constrained('organization_terms')->restrictOnDelete();
            $table->foreignUuid('user_id')->constrained('users')->restrictOnDelete();
            $table->string('position', 40);
            $table->date('starts_on');
            $table->date('ends_on');
            $table->timestampTz('revoked_at')->nullable();
            $table->foreignUuid('recorded_by')->constrained('users')->restrictOnDelete();
            $table->foreignUuid('revoked_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestampsTz();
            $table->index(['position', 'starts_on', 'ends_on']);
        });

        Schema::create('organization_mandates', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')->constrained('organizations')->restrictOnDelete();
            $table->foreignUuid('organization_term_id')->nullable()->constrained('organization_terms')->restrictOnDelete();
            $table->foreignUuid('recipient_id')->constrained('users')->restrictOnDelete();
            $table->foreignUuid('booking_id')->nullable()->unique()->constrained('bookings')->restrictOnDelete();
            $table->string('kind', 20);
            $table->string('status', 20)->default('pending');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->text('basis')->nullable();
            $table->foreignUuid('verified_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestampTz('verified_at')->nullable();
            $table->timestampTz('revoked_at')->nullable();
            $table->foreignUuid('revoked_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('revocation_reason')->nullable();
            $table->timestampsTz();
            $table->index(['organization_id', 'recipient_id', 'status']);
        });

        Schema::table('bookings', function (Blueprint $table): void {
            $table->unsignedInteger('document_version')->default(1);
            $table->json('organization_snapshot')->nullable();
        });
        Schema::table('booking_approvals', function (Blueprint $table): void {
            $table->string('position_snapshot', 80)->nullable();
            $table->string('organization_snapshot', 255)->nullable();
            $table->unsignedInteger('document_version')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('booking_approvals', function (Blueprint $table): void {
            $table->dropColumn(['position_snapshot', 'organization_snapshot', 'document_version']);
        });
        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropColumn(['document_version', 'organization_snapshot']);
        });
        Schema::dropIfExists('organization_mandates');
        Schema::dropIfExists('organization_positions');
        Schema::dropIfExists('organization_terms');
        Schema::table('organization_members', function (Blueprint $table): void {
            $table->dropColumn(['joined_at', 'ended_at']);
        });
    }
};
