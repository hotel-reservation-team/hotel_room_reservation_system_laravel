
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Add only columns that do not already exist.
        if (!Schema::hasColumn('rooms', 'room_type_id')) {
            Schema::table('rooms', function (Blueprint $table) {
                $table->foreignId('room_type_id')
                    ->nullable()
                    ->constrained('room_types')
                    ->restrictOnDelete();
            });
        }

        if (!Schema::hasColumn('rooms', 'room_number')) {
            Schema::table('rooms', function (Blueprint $table) {
                $table->string('room_number', 50)->nullable();
            });
        }

        if (!Schema::hasColumn('rooms', 'floor')) {
            Schema::table('rooms', function (Blueprint $table) {
                $table->unsignedTinyInteger('floor')->default(1);
            });
        }

        if (!Schema::hasColumn('rooms', 'status')) {
            Schema::table('rooms', function (Blueprint $table) {
                $table->enum('status', [
                    'available',
                    'occupied',
                    'maintenance',
                ])->default('available');
            });
        }

        if (!Schema::hasColumn('rooms', 'housekeeping_status')) {
            Schema::table('rooms', function (Blueprint $table) {
                $table->enum('housekeeping_status', [
                    'ready',
                    'dirty',
                    'cleaning',
                    'maintenance',
                ])->default('ready');
            });
        }

        if (!Schema::hasColumn('rooms', 'description')) {
            Schema::table('rooms', function (Blueprint $table) {
                $table->text('description')->nullable();
            });
        }

        // Copy legacy room numbers if the old column exists.
        if (
            Schema::hasColumn('rooms', 'number') &&
            Schema::hasColumn('rooms', 'room_number')
        ) {
            DB::statement("
                UPDATE rooms
                SET room_number = number
                WHERE room_number IS NULL
            ");
        }

        // Match existing rooms to their Room Types.
        if (
            Schema::hasColumn('rooms', 'type') &&
            Schema::hasColumn('rooms', 'room_type_id')
        ) {
            DB::statement("
                UPDATE rooms r
                JOIN room_types rt
                  ON LOWER(TRIM(rt.name)) = LOWER(TRIM(r.type))
                  OR LOWER(TRIM(rt.code)) = LOWER(TRIM(r.type))
                SET r.room_type_id = rt.id
                WHERE r.room_type_id IS NULL
            ");
        }

        // Preserve legacy active/inactive status.
        if (Schema::hasColumn('rooms', 'is_active')) {
            DB::statement("
                UPDATE rooms
                SET status = CASE
                    WHEN is_active = 1 THEN 'available'
                    ELSE 'maintenance'
                END
            ");
        }
    }

    public function down(): void
    {
        // Intentionally leave the integrated columns in place.
    }
};
