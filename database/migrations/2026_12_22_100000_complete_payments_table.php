<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('reservation_id')
                ->constrained('reservations')
                ->restrictOnDelete();
            $table->enum('payment_type', ['deposit', 'check_in']);
            $table->decimal('amount', 10, 2);
            $table->enum('payment_method', ['cash', 'bank_transfer']);
            $table->string('transaction_reference')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('recorded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropForeign(['reservation_id']);
            $table->dropForeign(['recorded_by']);
            $table->dropColumn([
                'reservation_id',
                'payment_type',
                'amount',
                'payment_method',
                'transaction_reference',
                'paid_at',
                'recorded_by',
            ]);
        });
    }
};
