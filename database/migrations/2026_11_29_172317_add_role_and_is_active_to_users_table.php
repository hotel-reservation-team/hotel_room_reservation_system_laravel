<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'role')) {
                $table->enum('role', ['admin', 'staff']);
            }

            if (! Schema::hasColumn('users', 'is_active')) {
                $table->boolean('is_active')->default(true);
            }
        });
        DB::statement("
            ALTER TABLE users
            MODIFY COLUMN role
            ENUM('admin', 'receptionist', 'guest', 'staff')
            NOT NULL DEFAULT 'guest'
        ");
    }

    public function down(): void
    {
        // These columns are owned by the original create_users_table migration.
        DB::statement("
            ALTER TABLE users
            MODIFY COLUMN role
            ENUM('admin', 'receptionist', 'guest')
            NOT NULL DEFAULT 'guest'
        ");
    }
};