<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\Room;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function checkOut(Reservation $reservation): JsonResponse
    {
        $checkedOutReservation = DB::transaction(function () use ($reservation) {

            // Lock reservation to prevent concurrent checkout operations.
            $reservation = Reservation::query()
                ->lockForUpdate()
                ->findOrFail($reservation->getKey());

            // Prevent duplicate checkout.
            if (
                $reservation->status === 'checked_out' ||
                $reservation->checked_out_at !== null
            ) {
                throw ValidationException::withMessages([
                    'reservation' => [
                        'This reservation has already been checked out.',
                    ],
                ]);
            }

            // Only checked-in reservations can check out.
            if ($reservation->status !== 'checked_in') {
                throw ValidationException::withMessages([
                    'reservation' => [
                        'Only checked-in reservations can check out.',
                    ],
                ]);
            }

            // Lock the room to prevent concurrent room updates.
            $room = Room::query()
                ->lockForUpdate()
                ->findOrFail($reservation->room_id);

            if ($room->status !== 'occupied') {
                throw ValidationException::withMessages([
                    'room' => [
                        'The room must be occupied before checkout.',
                    ],
                ]);
            }

            // Verify that the guest has completed payment.
            if (
                $reservation->payment_status !== 'paid' ||
                round((float) $reservation->remaining_amount, 2) !== 0.0
            ) {
                throw ValidationException::withMessages([
                    'payment' => [
                        'The remaining payment balance must be fully paid before checkout.',
                    ],
                ]);
            }

            $checkedOutAt = now();

            // Update reservation.
            $reservation->forceFill([
                'status' => 'checked_out',
                'checked_out_at' => $checkedOutAt,
            ])->save();

            // Release room, but mark it dirty until housekeeping cleans it.
            $room->update([
                'status' => 'available',
                'housekeeping_status' => 'dirty',
            ]);

            return $reservation->fresh()->load('room.roomType');
        });

        return response()->json([
            'success' => true,
            'message' => 'Guest checked out successfully.',
            'data' => [
                'reservation' => $checkedOutReservation,
                'room' => $checkedOutReservation->room,
                'checked_out_at' => $checkedOutReservation->checked_out_at,
            ],
        ]);
    }
}
