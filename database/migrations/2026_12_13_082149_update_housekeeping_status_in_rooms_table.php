<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
{
    DB::statement("
        ALTER TABLE rooms
        MODIFY housekeeping_status
        ENUM('ready', 'dirty', 'cleaning')
        NOT NULL DEFAULT 'ready'
    ");
}

public function down(): void
{
    DB::statement("
        ALTER TABLE rooms
        MODIFY housekeeping_status
        ENUM('ready', 'dirty', 'cleaning', 'maintenance')
        NOT NULL DEFAULT 'ready'
    ");
}
};
