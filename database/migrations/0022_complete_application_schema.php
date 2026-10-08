<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('sessions')) {
            Schema::create('sessions', function (Blueprint $table) {
                $table->string('id')->primary();
                $table->uuid('user_id')->nullable()->index();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->longText('payload');
                $table->integer('last_activity')->index();
            });
        } elseif (DB::getDriverName() === 'pgsql') {
            $type = DB::selectOne("select data_type from information_schema.columns where table_schema=current_schema() and table_name='sessions' and column_name='user_id'");
            if ($type && $type->data_type !== 'uuid') {
                if (DB::table('sessions')->whereNotNull('user_id')->exists()) throw new RuntimeException('Cannot convert sessions.user_id while legacy integer user IDs exist. Expire/migrate those sessions first.');
                DB::statement('ALTER TABLE sessions ALTER COLUMN user_id TYPE uuid USING NULL::uuid');
            }
        }
        if (! Schema::hasTable('password_reset_tokens')) {
            Schema::create('password_reset_tokens', function (Blueprint $table) {
                $table->string('email')->primary();
                $table->string('token');
                $table->timestamp('created_at')->nullable();
            });
        }
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 30)->nullable()->change();
        });
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('activity_context', 30)->nullable();
            $table->boolean('has_external_partner')->default(false);
            $table->boolean('is_commercial')->default(false);
            $table->jsonb('pricing_snapshot')->nullable();
            $table->decimal('price_amount', 15, 2)->nullable();
            $table->index(['facility_id', 'start_at', 'end_at']);
            $table->index(['user_id', 'created_at']);
        });
        Schema::table('facility_blocks', fn (Blueprint $table) => $table->index(['facility_id', 'start_at', 'end_at']));
        Schema::table('booking_approvals', fn (Blueprint $table) => $table->index(['status', 'deadline_at']));
    }

    public function down(): void
    {
        Schema::table('booking_approvals', fn (Blueprint $table) => $table->dropIndex(['status', 'deadline_at']));
        Schema::table('facility_blocks', fn (Blueprint $table) => $table->dropIndex(['facility_id', 'start_at', 'end_at']));
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex(['facility_id', 'start_at', 'end_at']);
            $table->dropIndex(['user_id', 'created_at']);
            $table->dropColumn(['activity_context', 'has_external_partner', 'is_commercial', 'pricing_snapshot', 'price_amount']);
        });
        if (DB::getDriverName() === 'pgsql' && Schema::hasTable('sessions')) {
            $type = DB::selectOne("select data_type from information_schema.columns where table_schema=current_schema() and table_name='sessions' and column_name='user_id'");
            if ($type && $type->data_type === 'uuid' && ! DB::table('sessions')->whereNotNull('user_id')->exists()) DB::statement('ALTER TABLE sessions ALTER COLUMN user_id TYPE bigint USING NULL::bigint');
        }
        // Preserve role and standard auth data on rollback.
    }
};
