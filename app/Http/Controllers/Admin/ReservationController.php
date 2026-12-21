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

                $validated['total_price'] = $nights * $room->roomType->base_nightly_rate;
                $validated['status'] = 'pending';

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
            'data' => $reservation->load('room.roomType'),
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
            $effectiveData = array_merge([
                'room_id' => $reservation->room_id,
                'check_in_date' => $reservation->check_in_date->format('Y-m-d'),
                'check_out_date' => $reservation->check_out_date->format('Y-m-d'),
                'status' => $reservation->status,
            ], $validated);

            if ($shouldRecalculatePrice) {
                $room = Room::with('roomType')
                    ->lockForUpdate()
                    ->findOrFail($effectiveData['room_id']);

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

                $validated['total_price'] =
                    $nights * $room->roomType->base_nightly_rate;
            } else {
                $this->ensureRoomIsAvailable($effectiveData, $reservation);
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

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Reservation $reservation): JsonResponse
    {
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
            ->whereIn('status', ['pending', 'confirmed'])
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
}
