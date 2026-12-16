<?php

namespace App\Http\Controllers;

use App\Http\Requests\RoomAvailabilityRequest;
use App\Models\Room;
use Illuminate\Http\JsonResponse;

class RoomAvailabilityController extends Controller
{
    public function index(RoomAvailabilityRequest $request): JsonResponse
    {
        $data = $request->validated();

        $rooms = Room::query()
            ->with('roomType')
            ->where('status', 'available')
            ->where('housekeeping_status', 'ready')
            ->whereHas('roomType', function ($query) use ($data) {
                $query->where('status', 'active')
                    ->when($data['guests'] ?? null, fn ($query, $guests) =>
                        $query->where('capacity', '>=', $guests)
                    )
                    ->when($data['room_type'] ?? null, function ($query, $type) {
                        $query->where(function ($query) use ($type) {
                            $query->where('code', $type)
                                ->orWhere('name', $type);
                        });
                    });
            })
            ->whereDoesntHave('reservations', function ($query) use ($data) {
                $query->whereIn('status', ['pending', 'confirmed'])
                    ->where('check_in_date', '<', $data['check_out_date'])
                    ->where('check_out_date', '>', $data['check_in_date'])
                    ->when($data['reservation_id'] ?? null, fn ($query, $id) => $query->where('id', '!=', $id));
            })
            ->orderBy('room_number')
            ->get();

        $rooms = $rooms->map(function (Room $room) {
            return [
                'id' => $room->id,
                'room_number' => $room->room_number,
                'floor' => $room->floor,
                'status' => $room->status,
                'housekeeping_status' => $room->housekeeping_status,
                'description' => $room->description,
                'room_type' => [
                    'id' => $room->roomType->id,
                    'name' => $room->roomType->name,
                    'code' => $room->roomType->code,
                    'capacity' => $room->roomType->capacity,
                    'base_nightly_rate' => $room->roomType->base_nightly_rate,
                    'facilities' => $room->roomType->facilities,
                    'image' => $room->roomType->image,
                ],
            ];
        });

        return response()->json([
            'data' => $rooms,
            'meta' => [
                'check_in_date' => $data['check_in_date'],
                'check_out_date' => $data['check_out_date'],
                'count' => $rooms->count(),
            ],
        ]);
    }
}
