<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReservationRequest;
use App\Http\Requests\UpdateReservationRequest;
use App\Models\Reservation;
use App\Models\Room;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReservationController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(['data' => Reservation::with('room.roomType')->latest()->paginate(20)]);
    }

    public function store(StoreReservationRequest $request): JsonResponse
    {
        $reservation = DB::transaction(function () use ($request) {
            $data = $request->validated();
            $room = Room::with('roomType')->lockForUpdate()->findOrFail($data['room_id']);
            $this->ensureRoomCanBeBooked($room, $data['check_in_date'], $data['check_out_date']);

            $nights = Carbon::parse($data['check_in_date'])->diffInDays(Carbon::parse($data['check_out_date']));
            $reservation = $room->reservations()->create([
                'check_in_date' => $data['check_in_date'],
                'check_out_date' => $data['check_out_date'],
                'status' => $data['status'] ?? 'pending',
                'total_price' => $room->roomType->base_nightly_rate * $nights,
            ]);

            return $reservation->load('room.roomType');
        });

        return response()->json(['message' => 'Reservation created successfully.', 'data' => $reservation], 201);
    }

    public function show(Reservation $reservation): JsonResponse
    {
        return response()->json(['data' => $reservation->load('room.roomType')]);
    }

    public function update(UpdateReservationRequest $request, Reservation $reservation): JsonResponse
    {
        $reservation = DB::transaction(function () use ($request, $reservation) {
            $data = $request->validated();
            $roomId = $data['room_id'] ?? $reservation->room_id;
            $checkIn = $data['check_in_date'] ?? $reservation->check_in_date->format('Y-m-d');
            $checkOut = $data['check_out_date'] ?? $reservation->check_out_date->format('Y-m-d');

            if ($checkOut <= $checkIn) {
                throw ValidationException::withMessages(['check_out_date' => ['The check-out date must be after the check-in date.']]);
            }

            // Lock old and target rooms in a stable order so moves serialize with bookings on either room.
            $roomIds = collect([$reservation->room_id, $roomId])->unique()->sort()->values();
            foreach ($roomIds as $lockedRoomId) {
                Room::whereKey($lockedRoomId)->lockForUpdate()->firstOrFail();
            }
            $room = Room::with('roomType')->findOrFail($roomId);
            $newStatus = $data['status'] ?? $reservation->status;
            if ($newStatus !== 'cancelled') {
                $this->ensureRoomCanBeBooked($room, $checkIn, $checkOut, $reservation->id);
            }

            $nights = Carbon::parse($checkIn)->diffInDays(Carbon::parse($checkOut));
            $reservation->fill([
                'room_id' => $room->id,
                'check_in_date' => $checkIn,
                'check_out_date' => $checkOut,
                'status' => $newStatus,
                'total_price' => $room->roomType->base_nightly_rate * $nights,
            ])->save();

            return $reservation->fresh()->load('room.roomType');
        });

        return response()->json(['message' => 'Reservation updated successfully.', 'data' => $reservation]);
    }

    public function destroy(Reservation $reservation): JsonResponse
    {
        $reservation->delete();

        return response()->json(['message' => 'Reservation deleted successfully.']);
    }

    private function ensureRoomCanBeBooked(Room $room, string $checkIn, string $checkOut, ?int $ignoreId = null): void
    {
        if ($room->status !== 'available' || $room->housekeeping_status !== 'ready' || $room->roomType->status !== 'active') {
            throw ValidationException::withMessages(['room_id' => ['This room is not currently available for reservation.']]);
        }

        $overlap = $room->reservations()
            ->whereIn('status', ['pending', 'confirmed'])
            ->where('check_in_date', '<', $checkOut)
            ->where('check_out_date', '>', $checkIn)
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists();

        if ($overlap) {
            throw ValidationException::withMessages(['room_id' => ['This room already has a reservation during the selected dates.']]);
        }
    }
}
