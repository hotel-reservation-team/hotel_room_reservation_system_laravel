
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('room_types', function (Blueprint $table) {
            $table->id();

            $table->string('name');
            $table->string('code', 50)->unique();

            $table->unsignedTinyInteger('capacity');

            $table->decimal('base_nightly_rate', 10, 2);

            $table->text('description')->nullable();

            $table->json('facilities')->nullable();

            $table->string('image')->nullable();

            $table->enum('status', [
                'active',
                'inactive'
            ])->default('active');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_types');
    }
};
