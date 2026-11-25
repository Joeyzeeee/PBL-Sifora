<?php

namespace Tests\Feature\Auth;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

abstract class AuthTestCase extends TestCase
{
    use RefreshDatabase { refreshDatabase as refreshPostgresDatabase; }

    public function refreshDatabase(): void
    {
        // PostgreSQL persists across test processes; keep the existing isolated
        // SQLite schema setup while rolling back Auth/Booking fixtures on PG.
        if (DB::getDriverName() === 'pgsql') {
            $this->refreshPostgresDatabase();
        }
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpIsolatedSchema();
    }

    protected function setUpIsolatedSchema(): void
    {
        // Spatie cache reset
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // 1. users
        if (! Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('name');
                $table->string('email')->nullable()->unique();
                $table->string('password');
                $table->timestamp('email_verified_at')->nullable();
                $table->string('remember_token', 100)->nullable();
                $table->string('login_id', 80)->nullable()->unique();
                $table->string('role', 30)->nullable();
                $table->string('phone', 30)->nullable();
                $table->string('account_status', 20)->default('active');
                $table->boolean('must_change_password')->default(true);
                $table->timestamps();
            });
        }

        // 2. external_profiles
        if (! Schema::hasTable('external_profiles')) {
            Schema::create('external_profiles', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('user_id')->unique();
                $table->string('identity_type', 30);
                $table->string('identity_number', 100);
                $table->string('institution_name')->nullable();
                $table->text('address')->nullable();
                $table->timestamps();
            });
        }

        // 3. organizations
        if (! Schema::hasTable('organizations')) {
            Schema::create('organizations', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('name');
                $table->string('abbreviation', 40)->nullable();
                $table->string('type', 40)->default('student_organization');
                $table->uuid('advisor_user_id')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // 4. organization_members
        if (! Schema::hasTable('organization_members')) {
            Schema::create('organization_members', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('organization_id');
                $table->uuid('user_id');
                $table->string('position', 100)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // 5. facility_categories
        if (! Schema::hasTable('facility_categories')) {
            Schema::create('facility_categories', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('name');
                $table->text('description')->nullable();
                $table->timestamps();
            });
        }

        // 6. facilities
        if (! Schema::hasTable('facilities')) {
            Schema::create('facilities', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('facility_category_id')->nullable();
                $table->string('code', 50)->unique();
                $table->string('name');
                $table->text('description')->nullable();
                $table->string('location')->nullable();
                $table->integer('capacity')->default(0);
                $table->decimal('rental_price', 15, 2)->default(0);
                $table->boolean('allow_external')->default(false);
                $table->boolean('requires_payment')->default(false);
                $table->string('status', 30)->default('available');
                $table->string('opening_time', 10)->default('08:00');
                $table->string('closing_time', 10)->default('20:00');
                $table->text('terms')->nullable();
                $table->timestamps();
            });
        }

        // 7. bookings
        if (! Schema::hasTable('bookings')) {
            Schema::create('bookings', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('booking_code', 50)->unique();
                $table->uuid('user_id');
                $table->uuid('organization_id')->nullable();
                $table->uuid('facility_id');
                $table->string('applicant_type', 20);
                $table->string('event_name');
                $table->text('event_description')->nullable();
                $table->text('purpose')->nullable();
                $table->integer('participant_count')->nullable();
                $table->timestamp('start_at');
                $table->timestamp('end_at');
                $table->string('status', 30)->default('draft');
                $table->timestamp('submitted_at')->nullable();
                $table->timestamp('payment_due_at')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->timestamp('cancelled_at')->nullable();
                $table->string('activity_context', 30)->nullable();
                $table->boolean('has_external_partner')->default(false);
                $table->boolean('is_commercial')->default(false);
                $table->json('pricing_snapshot')->nullable();
                $table->decimal('price_amount', 15, 2)->nullable();
                $table->timestamps();
            });
        }

        // 8. booking_approvals
        if (! Schema::hasTable('booking_approvals')) {
            Schema::create('booking_approvals', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('booking_id');
                $table->uuid('workflow_step_id')->nullable();
                $table->uuid('approver_id')->nullable();
                $table->integer('step_order')->default(1);
                $table->string('role_name', 80);
                $table->string('step_name');
                $table->integer('deadline_hours')->nullable();
                $table->string('status', 30)->default('pending');
                $table->text('note')->nullable();
                $table->timestamp('assigned_at')->nullable();
                $table->timestamp('deadline_at')->nullable();
                $table->timestamp('decided_at')->nullable();
                $table->integer('reminder_count')->default(0);
                $table->timestamp('last_reminded_at')->nullable();
                $table->timestamp('escalated_at')->nullable();
                $table->timestamps();
            });
        }

        // 8a. facility_blocks
        if (! Schema::hasTable('facility_blocks')) {
            Schema::create('facility_blocks', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('facility_id');
                $table->string('reason')->nullable();
                $table->timestamp('start_at');
                $table->timestamp('end_at');
                $table->string('status', 30)->default('active');
                $table->boolean('is_active')->default(true);
                $table->timestamp('released_at')->nullable();
                $table->timestamps();
            });
        }

        // 8b. facility_daily_rates
        if (! Schema::hasTable('facility_daily_rates')) {
            Schema::create('facility_daily_rates', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('facility_id');
                $table->decimal('rate', 15, 2)->default(0);
                $table->string('status', 30)->default('approved');
                $table->date('effective_date')->nullable();
                $table->timestamps();
            });
        }

        // 8c. maintenance_tasks
        if (! Schema::hasTable('maintenance_tasks')) {
            Schema::create('maintenance_tasks', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('facility_id');
                $table->string('task_code')->nullable();
                $table->string('title')->nullable();
                $table->string('status', 30)->default('scheduled');
                $table->boolean('safety_hold')->default(false);
                $table->timestamp('scheduled_start_at')->nullable();
                $table->timestamp('scheduled_end_at')->nullable();
                $table->timestamp('handover_start_at')->nullable();
                $table->timestamps();
            });
        }

        // 8d. facility_images
        if (! Schema::hasTable('facility_images')) {
            Schema::create('facility_images', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('facility_id');
                $table->string('image_path');
                $table->boolean('is_primary')->default(false);
                $table->timestamps();
            });
        }

        // 9. Spatie permissions tables
        if (! Schema::hasTable('permissions')) {
            Schema::create('permissions', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('guard_name');
                $table->timestamps();
                $table->unique(['name', 'guard_name']);
            });
        }

        if (! Schema::hasTable('roles')) {
            Schema::create('roles', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('guard_name');
                $table->timestamps();
                $table->unique(['name', 'guard_name']);
            });
        }

        if (! Schema::hasTable('model_has_permissions')) {
            Schema::create('model_has_permissions', function (Blueprint $table) {
                $table->unsignedBigInteger('permission_id');
                $table->string('model_type');
                $table->uuid('model_id');
                $table->primary(['permission_id', 'model_id', 'model_type']);
            });
        }

        if (! Schema::hasTable('model_has_roles')) {
            Schema::create('model_has_roles', function (Blueprint $table) {
                $table->unsignedBigInteger('role_id');
                $table->string('model_type');
                $table->uuid('model_id');
                $table->primary(['role_id', 'model_id', 'model_type']);
            });
        }

        if (! Schema::hasTable('role_has_permissions')) {
            Schema::create('role_has_permissions', function (Blueprint $table) {
                $table->unsignedBigInteger('permission_id');
                $table->unsignedBigInteger('role_id');
                $table->primary(['permission_id', 'role_id']);
            });
        }

        // 10. password_reset_tokens
        if (! Schema::hasTable('password_reset_tokens')) {
            Schema::create('password_reset_tokens', function (Blueprint $table) {
                $table->string('email')->primary();
                $table->string('token');
                $table->timestamp('created_at')->nullable();
            });
        }

        // Seed roles
        foreach (['student', 'advisor', 'bau', 'leadership', 'external'] as $r) {
            Role::firstOrCreate(['name' => $r, 'guard_name' => 'web']);
        }
    }
}
