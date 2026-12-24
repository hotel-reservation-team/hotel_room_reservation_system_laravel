<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\Room;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;

class ReservationController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): JsonResponse
    {
        $reservations = Reservation::with('room.roomType')->latest()->paginate(10);

        return response()->json([
            'success' => true,
            'message' => 'Reservations retrieved successfully.',
            'data' => $reservations,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $this->validatedData($request);
        $reservation = DB::transaction(
            function () use ($validated) {
                $room = Room::with('roomType')
                    ->lockForUpdate()
                    ->findOrFail($validated['room_id']);
                if (
                    !$room->roomType ||
                    $room->status !== 'available' ||
                    $room->housekeeping_status !== 'ready' ||
                    $room->roomType->status !== 'active'
                ) {
                    throw ValidationException::withMessages([
                        'room_id' => ['This room is currently unavailable.'],
                    ]);
                }
                $this->ensureRoomIsAvailable($validated);

                $nights = Carbon::parse($validated['check_in_date'])
                    ->diffInDays(Carbon::parse($validated['check_out_date']));

                $totalPrice = $nights * $room->roomType->base_nightly_rate;

                $depositAmount = round($totalPrice * 0.30, 2);

                $remainingAmount = round($totalPrice - $depositAmount, 2);

                $validated['total_price'] = $totalPrice;
                $validated['deposit_amount'] = $depositAmount;
                $validated['deposit_due'] = $depositAmount;
                $validated['remaining_amount'] = $remainingAmount;
                $validated['payment_status'] = 'unpaid';
                $validated['status'] = 'pending';
                $validated['reservation_code'] = $this->generateReservationCode();

                return Reservation::create($validated);
            }
        );

        return response()->json([
            'success' => true,
            'message' => 'Reservation created successfully.',
            'data' => $reservation->load('room.roomType'),
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Reservation $reservation): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $reservation->load([
                'room.roomType',
                'payments.recordedBy:id,name',
            ]),
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function update(Request $request, Reservation $reservation): JsonResponse
    {
        $validated = $this->validatedData($request, $reservation);

        $shouldRecalculatePrice =
            $request->has('room_id') ||
            $request->has('check_in_date') ||
            $request->has('check_out_date');

        $updatedReservation = DB::transaction(function () use (
            $validated,
            $reservation,
            $shouldRecalculatePrice
        ) {
            $reservation = Reservation::query()
                ->lockForUpdate()
                ->findOrFail($reservation->getKey());

            $effectiveData = array_merge([
                'room_id' => $reservation->room_id,
                'check_in_date' => $reservation->check_in_date->format('Y-m-d'),
                'check_out_date' => $reservation->check_out_date->format('Y-m-d'),
                'status' => $reservation->status,
            ], $validated);

            if ($shouldRecalculatePrice) {
                if (in_array($reservation->status, ['checked_in', 'checked_out'], true)) {
                    throw ValidationException::withMessages([
                        'reservation' => [
                            'Room or date changes are not allowed after check-in or check-out.',
                        ],
                    ]);
                }

                $room = Room::with('roomType')
                    ->lockForUpdate()
                    ->findOrFail($effectiveData['room_id']);

                if (
                    $this->depositPaid($reservation) > 0
                    && $effectiveData['room_id'] !== $reservation->room_id
                    && Room::whereKey($reservation->room_id)->value('room_type_id')
                        !== $room->room_type_id
                ) {
                    throw ValidationException::withMessages([
                        'room_id' => [
                            'Changing to a different room type after a deposit has been paid is not supported. Cancel the reservation and create a new one instead.',
                        ],
                    ]);
                }

                if (
                    !$room->roomType ||
                    $room->status !== 'available' ||
                    $room->housekeeping_status !== 'ready' ||
                    $room->roomType->status !== 'active'
                ) {
                    throw ValidationException::withMessages([
                        'room_id' => ['This room is currently unavailable.'],
                    ]);
                }

                $this->ensureRoomIsAvailable($effectiveData, $reservation);

                $nights = Carbon::parse($effectiveData['check_in_date'])
                    ->diffInDays(Carbon::parse($effectiveData['check_out_date']));

                $totalPrice = $nights * $room->roomType->base_nightly_rate;

                $depositAmount = round($totalPrice * 0.30, 2);

                $remainingAmount = round($totalPrice - $depositAmount, 2);
                $depositPaid = $this->depositPaid($reservation);

                $validated['total_price'] = $totalPrice;
                $validated['deposit_amount'] = $depositAmount;
                $validated['deposit_due'] = $this->depositDueAfterPriceChange(
                    $reservation,
                    $totalPrice,
                    $depositAmount,
                    $depositPaid
                );
                $validated['remaining_amount'] = $remainingAmount;

                if ($depositPaid <= 0) {
                    $validated['status'] = 'pending';
                    $validated['payment_status'] = 'unpaid';
                } else {
                    $validated['payment_status'] = 'partially_paid';

                    // A paid deposit keeps the reservation active when dates
                    // are reduced. An explicit cancellation is still allowed.
                    if (($validated['status'] ?? $reservation->status) !== 'cancelled') {
                        $validated['status'] = 'confirmed';
                    }
                }
            } else {
                $this->ensureRoomIsAvailable($effectiveData, $reservation);
            }

            $requestedStatus = $validated['status'] ?? null;
            if ($requestedStatus === 'pending' && $this->depositPaid($reservation) > 0) {
                throw ValidationException::withMessages([
                    'status' => ['A reservation with a recorded deposit cannot return to pending.'],
                ]);
            }

            if (
                $requestedStatus === 'confirmed'
                && ((float) $reservation->deposit_due > 0
                    || $this->depositPaid($reservation) <= 0)
            ) {
                throw ValidationException::withMessages([
                    'status' => ['A reservation cannot be confirmed before the deposit is recorded.'],
                ]);
            }

            if (($validated['status'] ?? null) === 'confirmed'
                && (float) $reservation->deposit_due > 0
            ) {
                throw ValidationException::withMessages([
                    'status' => ['A reservation cannot be confirmed before the deposit is paid.'],
                ]);
            }

            $reservation->update($validated);

            return $reservation->fresh()->load('room.roomType');
        });

        return response()->json([
            'success' => true,
            'message' => 'Reservation updated successfully.',
            'data' => $updatedReservation,
        ]);
    }

    private function depositPaid(Reservation $reservation): float
    {
        return round((float) $reservation->payments()
            ->where('payment_type', 'deposit')
            ->sum('amount'), 2);
    }

    private function depositDueAfterPriceChange(
        Reservation $reservation,
        float $newTotalPrice,
        float $newDepositAmount,
        float $depositPaid
    ): float {
        $oldTotalPrice = (float) $reservation->total_price;
        $oldDepositAmount = (float) $reservation->deposit_amount;

        if ($depositPaid <= 0) {
            return $newDepositAmount;
        }

        if ($newTotalPrice > $oldTotalPrice) {
            // If a previous reduction left the historical deposit larger than
            // the current reference deposit, the old payment is not credited
            // against the later extension. Only the extension's deposit is due.
            if ($depositPaid > $oldDepositAmount) {
                return round(max($newDepositAmount - $oldDepositAmount, 0), 2);
            }

            return round(max($newDepositAmount - $depositPaid, 0), 2);
        }

        // A reduction never creates a refund or a negative due amount.
        return round(max($newDepositAmount - $depositPaid, 0), 2);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Reservation $reservation): JsonResponse
    {
        if ($reservation->payments()->exists()) {
            throw ValidationException::withMessages([
                'reservation' => [
                    'Reservations with payment history cannot be deleted. Cancel the reservation instead.',
                ],
            ]);
        }

        $reservation->delete();

        return response()->json([
            'success' => true,
            'message' => 'Reservation deleted successfully.',
        ]);
    }

    private function validatedData(Request $request, ?Reservation $reservation = null): array
    {
        $required = $reservation ? ['sometimes', 'required'] : ['required'];
        $checkOutRules = [...$required, 'date', 'date_format:Y-m-d'];

        // Apply Laravel's field-level rule when both dates are present. For a
        // partial update, the combined-date check below handles the existing
        // reservation date.
        if (
            !$reservation
            || ($request->has('check_in_date') && $request->has('check_out_date'))
        ) {
            $checkOutRules[] = 'after:check_in_date';
        }

        $validated = $request->validate([
            'room_id' => [...$required, 'integer', 'exists:rooms,id'],
            'guest_name' => [...$required, 'string', 'max:255'],
            'guest_email' => [...$required, 'email', 'max:255'],
            'guest_phone' => ['nullable', 'string', 'max:30'],
            'check_in_date' => [...$required, 'date', 'date_format:Y-m-d'],
            'check_out_date' => $checkOutRules,
            'adults' => [...$required, 'integer', 'min:1', 'max:255'],
            // Optional, but null is rejected because the database column is NOT NULL.
            'children' => ['sometimes', 'integer', 'min:0', 'max:255'],
            'special_requests' => ['nullable', 'string'],
            // 'total_price' => ['nullable', 'numeric', 'min:0'],
            'status' => [
                'sometimes',
                Rule::in(['pending', 'confirmed', 'cancelled']),
            ],
        ]);
        $checkIn = $validated['check_in_date']
            ?? $reservation?->check_in_date?->format('Y-m-d');
        $checkOut = $validated['check_out_date']
            ?? $reservation?->check_out_date?->format('Y-m-d');
        if (
            $checkIn && $checkOut
            && Carbon::parse($checkOut)->lessThanOrEqualTo(Carbon::parse($checkIn))
        ) {
            throw ValidationException::withMessages([
                'check_out_date' => [
                    'The check-out date must be after the check-in date.',
                ],
            ]);
        }

        // Do not reject an old reservation when updating unrelated fields, but
        // reject past dates on create or whenever the dates are changed.
        if (
            $checkIn
            && (!$reservation
                || $request->has('check_in_date')
                || $request->has('check_out_date'))
            && Carbon::parse($checkIn)->isBefore(Carbon::today())
        ) {
            throw ValidationException::withMessages([
                'check_in_date' => [
                    'The check-in date must be today or a future date.',
                ],
            ]);
        }

        return $validated;
    }

    private function ensureRoomIsAvailable(array $data, ?Reservation $reservation = null): void
    {
        $roomId = $data['room_id'] ?? $reservation?->room_id;
        $checkIn = $data['check_in_date'] ?? $reservation?->check_in_date?->format('Y-m-d');
        $checkOut = $data['check_out_date'] ?? $reservation?->check_out_date?->format('Y-m-d');

        if (!$roomId || !$checkIn || !$checkOut) {
            return;
        }

        $status = $data['status'] ?? $reservation?->status ?? 'pending';

        if ($status === 'cancelled') {
            return;
        }

        $query = Reservation::query()
            ->where('room_id', $roomId)
            ->whereIn('status', ['pending', 'confirmed', 'checked_in'])
            ->where('check_in_date', '<', $checkOut)
            ->where('check_out_date', '>', $checkIn);

        if ($reservation) {
            $query->where('id', '!=', $reservation->getKey());
        }

        if ($query->exists()) {
            abort(response()->json([
                'success' => false,
                'message' => 'This room is already reserved for the selected dates.',
            ], 422));
        }
    }
    private function generateReservationCode(): string
    {
        do {
            $code = 'RES-' . now()->year . '-' . strtoupper(Str::random(6));

            $exists = Reservation::where('reservation_code', $code)->exists();
        } while ($exists);
        return $code;
    }

    public function lookup(string $reservation_code): JsonResponse
    {
        $reservation = Reservation::with([
            'room.roomType',
            'payments.recordedBy:id,name',
        ])
            ->where('reservation_code', $reservation_code)
            ->first();
        if (!$reservation) {
            return response()->json([
                'success' => false,
                'message' => 'Reservation not found.',
            ], 404);
        }
        return response()->json([
            'success' => true,
            'message' => 'Reservation retrieved successfully.',
            'data' => $reservation,
        ]);
    }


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
        if (!$reservation->check_in_date->isSameDay(today())) {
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

        if (
            (float) $reservation->deposit_due > 0 ||
            $depositPaid <= 0
        ) {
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
            round($totalPaid, 2) < round((float) $reservation->total_price, 2)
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
