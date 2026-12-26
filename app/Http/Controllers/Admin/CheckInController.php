<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\Room;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckInController extends Controller
{
    public function checkIn(
        Request $request,
        Reservation $reservation
    ): JsonResponse {

        $request->validate([
            'identity_verified' => ['required', 'accepted'],
        ]);

        $checkedInReservation = DB::transaction(function () use ($reservation) {

            $reservation = Reservation::query()
                ->lockForUpdate()
                ->findOrFail($reservation->getKey());

            if ($reservation->status === 'checked_in') {
                throw ValidationException::withMessages([
                    'reservation' => [
                        'This reservation has already been checked in.',
                    ],
                ]);
            }

            if ($reservation->status !== 'confirmed') {
                throw ValidationException::withMessages([
                    'reservation' => [
                        'Only confirmed reservations can check in.',
                    ],
                ]);
            }

            $todayInCambodia = now('Asia/Phnom_Penh')->toDateString();

            $reservationCheckInDate = $reservation->check_in_date->toDateString();

            if ($reservationCheckInDate !== $todayInCambodia) {
                throw ValidationException::withMessages([
                    'check_in_date' => [
                        'Check-in is only allowed on the reserved check-in date.',
                    ],
                ]);
            }

            $room = Room::query()
                ->lockForUpdate()
                ->findOrFail($reservation->room_id);

            if ($room->status !== 'available') {
                throw ValidationException::withMessages([
                    'room' => [
                        'This room is not available for check-in.',
                    ],
                ]);
            }

            if ($room->housekeeping_status !== 'ready') {
                throw ValidationException::withMessages([
                    'room' => [
                        'This room is not ready for guest check-in.',
                    ],
                ]);
            }

            $depositPaid = (float) $reservation->payments()
                ->where('payment_type', 'deposit')
                ->whereNotNull('paid_at')
                ->sum('amount');

            if ((float) $reservation->deposit_due > 0) {
                throw ValidationException::withMessages([
                    'deposit' => [
                        'The required deposit payment has not been completed.',
                    ],
                ]);
            }

            $totalPaid = (float) $reservation->payments()
                ->whereNotNull('paid_at')
                ->sum('amount');

            if (
                $reservation->payment_status !== 'paid' ||
                (float) $reservation->remaining_amount != 0 ||
                round($totalPaid, 2) <
                    round((float) $reservation->total_price, 2)
            ) {
                throw ValidationException::withMessages([
                    'payment' => [
                        'The remaining balance must be fully paid before check-in.',
                    ],
                ]);
            }

            $reservation->forceFill([
                'status' => 'checked_in',
                'checked_in_at' => now(),
            ])->save();

            $room->update([
                'status' => 'occupied',
            ]);

            return $reservation->fresh()->load('room.roomType');
        });

        return response()->json([
            'success' => true,
            'message' => 'Guest checked in successfully.',
            'data' => [
                'reservation' => $checkedInReservation,
                'room' => $checkedInReservation->room,
                'checked_in_at' => $checkedInReservation->checked_in_at,
            ],
        ]);
    }
}
