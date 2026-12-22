<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("\n            ALTER TABLE reservations\n            MODIFY status\n            ENUM('pending', 'confirmed', 'checked_in', 'checked_out', 'cancelled')\n            NOT NULL DEFAULT 'pending'\n        ");
    }

    public function down(): void
    {
        DB::statement("\n            ALTER TABLE reservations\n            MODIFY status\n            ENUM('pending', 'confirmed', 'cancelled')\n            NOT NULL DEFAULT 'pending'\n        ");
    }
};
