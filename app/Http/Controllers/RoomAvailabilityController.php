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
            ->where('is_active', true)
            ->when($data['guests'] ?? null, fn ($query, $guests) => $query->where('capacity', '>=', $guests))
            ->when($data['room_type'] ?? null, fn ($query, $type) => $query->where('type', $type))
            ->whereDoesntHave('reservations', function ($query) use ($data) {
                $query->whereIn('status', ['pending', 'confirmed'])
                    ->where('check_in_date', '<', $data['check_out_date'])
                    ->where('check_out_date', '>', $data['check_in_date']);
            })
            ->orderBy('number')
            ->get(['id', 'number', 'type', 'capacity', 'price_per_night']);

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
