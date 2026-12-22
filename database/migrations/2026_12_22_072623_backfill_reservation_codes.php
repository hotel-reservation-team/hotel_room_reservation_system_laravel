<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $reservations = DB::table('reservations')
            ->whereNull('reservation_code')
            ->orderBy('id')->get(['id', 'created_at']);
        foreach ($reservations as $reservation) {
            $year = $reservation->created_at ?
                date('Y', strtotime($reservation->created_at)) : date('Y');

            do {
                $code = 'RES-' . $year . '-' . strtoupper(Str::random(6));

                $exists = DB::table('reservations')
                    ->where('reservation_code', $code)
                    ->exists();
            } while ($exists);

            DB::table('reservations')
                ->where('id', $reservation->id)
                ->update([
                    'reservation_code' => $code,
                ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Keep generated reservation codes when rolling back.
    }
};
