
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        $reservations = DB::table('reservations')
            ->whereNull('reservation_code')
            ->get(['id', 'created_at']);

        foreach ($reservations as $reservation) {
            $year = date('Y', strtotime($reservation->created_at));

            $code = 'RES-' . $year . '-' . strtoupper(Str::random(6));

            while (
                DB::table('reservations')
                    ->where('reservation_code', $code)
                    ->exists()
            ) {
                $code = 'RES-' . $year . '-' . strtoupper(Str::random(6));
            }

            DB::table('reservations')
                ->where('id', $reservation->id)
                ->update([
                    'reservation_code' => $code,
                ]);
        }
    }

    public function down(): void
    {
        // Keep generated reservation codes.
    }
};
