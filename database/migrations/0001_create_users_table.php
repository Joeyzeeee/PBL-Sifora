<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ekstensi pgcrypto hanya dijalankan jika bukan SQLite
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('CREATE EXTENSION IF NOT EXISTS pgcrypto');
        }

        Schema::create('users', function (Blueprint $table) {
            // UUID default di-handle berbeda untuk SQLite agar tidak error syntax
            if (DB::getDriverName() === 'sqlite') {
                $table->uuid('id')->primary();
            } else {
                $table->uuid('id')->primary()->default(DB::raw('gen_random_uuid()'));
            }

            $table->string('name');
            $table->string('email')->nullable()->unique();
            $table->string('password');
            $table->timestampTz('email_verified_at')->nullable();
            $table->string('remember_token', 100)->nullable();
            $table->string('login_id', 80)->nullable()->unique();
            $table->string('role', 30);
            $table->string('phone', 30)->nullable();
            $table->string('account_status', 20)->default('active');
            $table->boolean('must_change_password')->default(true);
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};