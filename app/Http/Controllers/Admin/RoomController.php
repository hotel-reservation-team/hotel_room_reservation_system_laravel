<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRoomRequest;
use App\Http\Requests\UpdateRoomRequest;
use App\Http\Requests\UpdateRoomStatusRequest;
use App\Models\Room;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RoomController extends Controller
{
    /**
     * Get all rooms with search, filters, and pagination.
     */
    public function index(Request $request): JsonResponse
    {
        // Validate query parameters
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:available,occupied,maintenance'],
            'housekeeping_status' => ['nullable', 'in:ready,dirty,cleaning'],
            'room_type_id' => ['nullable', 'integer', 'exists:room_types,id'],
            'floor' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        // Start query with Room Type relationship
        $query = Room::with('roomType');

        // Search by room number, description, room type name or code
        $query->when($validated['search'] ?? null, function ($query, $search) {
            $query->where(function ($q) use ($search) {
                $q->where('room_number', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhereHas('roomType', function ($roomTypeQuery) use ($search) {
                        $roomTypeQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%");
                    });
            });
        });

        // Filter by room status
        $query->when($validated['status'] ?? null, function ($query, $status) {
            $query->where('status', $status);
        });

        // Filter by housekeeping status
        $query->when($validated['housekeeping_status'] ?? null, function ($query, $status) {
            $query->where('housekeeping_status', $status);
        });

        // Filter by room type
        $query->when($validated['room_type_id'] ?? null, function ($query, $id) {
            $query->where('room_type_id', $id);
        });

        // Filter by floor
        $query->when($validated['floor'] ?? null, function ($query, $floor) {
            $query->where('floor', $floor);
        });

        // Pagination (default 10 rooms per page)
        $rooms = $query
            ->orderBy('room_number')
            ->paginate($validated['per_page'] ?? 10)
            ->withQueryString();

        return response()->json($rooms);
    }

    /**
     * Create a new room.
     */
    public function store(StoreRoomRequest $request): JsonResponse
    {
        $room = Room::create($request->validated());

        return response()->json([
            'message' => 'Room created successfully.',
            'data' => $room->load('roomType'),
        ], 201);
    }

    /**
     * Get one room by ID.
     */
    public function show(Room $room): JsonResponse
    {
        return response()->json([
            'data' => $room->load('roomType'),
        ]);
    }

    /**
     * Update a room.
     */
    public function update(
        UpdateRoomRequest $request,
        Room $room
    ): JsonResponse {
        $room->update($request->validated());

        return response()->json([
            'message' => 'Room updated successfully.',
            'data' => $room->fresh()->load('roomType'),
        ]);
    }

    /**
     * Delete a room.
     */
    public function destroy(Room $room): JsonResponse
    {
        $room->delete();

        return response()->json([
            'message' => 'Room deleted successfully.',
        ]);
    }

    /**
     * Update room status.
     */
    public function updateStatus(
        UpdateRoomStatusRequest $request,
        Room $room
    ): JsonResponse {
        $room->update($request->validated());

        return response()->json([
            'message' => 'Room status updated successfully.',
            'data' => $room->fresh()->load('roomType'),
        ]);
    }
}
