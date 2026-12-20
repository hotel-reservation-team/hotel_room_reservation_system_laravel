<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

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

        $this->ensureRoomIsAvailable($validated);

        $reservation = DB::transaction(
            fn (): Reservation => Reservation::create($validated)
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

        $this->ensureRoomIsAvailable($validated, $reservation);

        $reservation->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Reservation updated successfully.',
            'data' => $reservation->fresh()->load('room.roomType'),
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
        $required = $reservation ? 'sometimes|required' : 'required';

        return $request->validate([
            'room_id' => [$required, 'integer', 'exists:rooms,id'],
            'guest_name' => [$required, 'string', 'max:255'],
            'guest_email' => [$required, 'email', 'max:255'],
            'guest_phone' => ['nullable', 'string', 'max:30'],
            'check_in_date' => [$required, 'date', 'date_format:Y-m-d'],
            'check_out_date' => [$required, 'date', 'date_format:Y-m-d', 'after:check_in_date'],
            'adults' => [$required, 'integer', 'min:1', 'max:255'],
            'children' => ['nullable', 'integer', 'min:0', 'max:255'],
            'special_requests' => ['nullable', 'string'],
            'total_price' => ['nullable', 'numeric', 'min:0'],
            'status' => [
                'sometimes',
                Rule::in(['pending', 'confirmed', 'cancelled']),
            ],
        ]);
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
