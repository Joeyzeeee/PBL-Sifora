<?php

namespace Tests\Feature\Booking;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\Feature\Auth\AuthTestCase;

abstract class BookingTestCase extends AuthTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpBookingSchema();
    }

    protected function setUpBookingSchema(): void
    {
        if (Schema::hasTable('bookings') && ! Schema::hasColumn('bookings', 'partner_organization_id')) {
            Schema::table('bookings', fn (Blueprint $table) => $table->uuid('partner_organization_id')->nullable());
        }

        // 1. facility_images
        if (! Schema::hasTable('facility_images')) {
            Schema::create('facility_images', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('facility_id');
                $table->string('image_path');
                $table->boolean('is_primary')->default(false);
                $table->timestamps();
            });
        }

        // 2. facility_blocks
        if (! Schema::hasTable('facility_blocks')) {
            Schema::create('facility_blocks', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('facility_id');
                $table->timestamp('start_at');
                $table->timestamp('end_at');
                $table->text('reason');
                $table->uuid('created_by')->nullable();
                $table->timestamps();
            });
        }

        // 2. booking_documents
        if (! Schema::hasTable('booking_documents')) {
            Schema::create('booking_documents', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('booking_id');
                $table->string('document_type', 50);
                $table->string('original_name');
                $table->string('file_path');
                $table->uuid('uploaded_by')->nullable();
                $table->timestamps();
            });
        }

        // 3. booking_status_histories
        if (! Schema::hasTable('booking_status_histories')) {
            Schema::create('booking_status_histories', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('booking_id');
                $table->string('old_status', 30)->nullable();
                $table->string('new_status', 30);
                $table->uuid('changed_by')->nullable();
                $table->text('note')->nullable();
                $table->timestamp('created_at')->nullable();
            });
        }

        // 4. approval_workflows
        if (! Schema::hasTable('approval_workflows')) {
            Schema::create('approval_workflows', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('name');
                $table->string('applicant_type', 20);
                $table->uuid('facility_id')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // 5. approval_workflow_steps
        if (! Schema::hasTable('approval_workflow_steps')) {
            Schema::create('approval_workflow_steps', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('approval_workflow_id');
                $table->integer('step_order');
                $table->string('role_name', 80);
                $table->string('step_name');
                $table->integer('deadline_hours')->nullable();
                $table->boolean('is_required')->default(true);
                $table->timestamps();
            });
        }

        // 6. activity_logs
        if (! Schema::hasTable('activity_logs')) {
            Schema::create('activity_logs', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('user_id')->nullable();
                $table->string('action', 100);
                $table->string('subject_type', 100);
                $table->uuid('subject_id');
                $table->text('description')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->timestamp('created_at')->nullable();
            });
        }
    }
}
