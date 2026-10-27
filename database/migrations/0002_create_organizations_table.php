<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organizations', function (Blueprint $table) {
            // Tangani UUID agar aman untuk SQLite maupun PostgreSQL
            if (DB::getDriverName() === 'sqlite') {
                $table->uuid('id')->primary();
            } else {
                $table->uuid('id')->primary()->default(DB::raw('gen_random_uuid()'));
            }
            $table->string('name');
            $table->string('abbreviation', 40)->nullable();
            $table->string('type', 40)->default('student_organization');
            $table->uuid('advisor_user_id')->nullable();
            $table->foreign('advisor_user_id')->references('id')->on('users')->onDelete('set null');
            $table->boolean('is_active')->default(true);
            $table->timestampTz('created_at')->nullable();
            $table->timestampTz('updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organizations');
    }
};
