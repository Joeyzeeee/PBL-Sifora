<?php

use App\Support\SystemRoles;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        SystemRoles::ensureCoreRoles();
    }

    public function down(): void
    {
        // Additive role initialization is intentionally preserved on rollback.
    }
};
