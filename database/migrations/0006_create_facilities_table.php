<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('facilities', function (Blueprint $table) {
            if (DB::getDriverName() === 'sqlite') {
                $table->uuid('id')->primary();
            } else {
                $table->uuid('id')->primary()->default(DB::raw('gen_random_uuid()'));
            }
            $table->uuid('facility_category_id');
            $table->foreign('facility_category_id')->references('id')->on('facility_categories')->onDelete('restrict')->onUpdate('restrict');
            $table->string('code', 40)->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('location')->nullable();
            $table->integer('capacity');
            $table->decimal('rental_price', 15, 2)->nullable();
            $table->boolean('allow_external')->default(false);
            $table->boolean('requires_payment')->default(false);
            $table->string('status', 20)->default('available');
            $table->time('opening_time')->nullable();
            $table->time('closing_time')->nullable();
            $table->text('terms')->nullable();
            $table->timestampTz('created_at')->nullable();
            $table->timestampTz('updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('facilities');
    }
};
