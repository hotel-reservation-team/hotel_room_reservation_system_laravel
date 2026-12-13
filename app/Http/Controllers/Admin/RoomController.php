<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRoomRequest;
use App\Http\Requests\UpdateRoomRequest;
use App\Http\Requests\UpdateRoomStatusRequest;
use App\Models\Room;
use Illuminate\Http\JsonResponse;

class RoomController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(['data' => Room::query()->orderBy('room_number')->get()]);
    }

    public function store(StoreRoomRequest $request): JsonResponse
    {
        $room = Room::create($request->validated());

        return response()->json(['message' => 'Room created successfully.', 'data' => $room], 201);
    }

    public function show(Room $room): JsonResponse
    {
        return response()->json(['data' => $room]);
    }

    public function update(UpdateRoomRequest $request, Room $room): JsonResponse
    {
        $room->update($request->validated());

        return response()->json(['message' => 'Room updated successfully.', 'data' => $room->fresh()]);
    }

    public function destroy(Room $room): JsonResponse
    {
        $room->delete();

        return response()->json(['message' => 'Room deleted successfully.']);
    }

    public function updateStatus(UpdateRoomStatusRequest $request, Room $room): JsonResponse
    {
        $room->update($request->validated());

        return response()->json(['message' => 'Room status updated successfully.', 'data' => $room->fresh()]);
    }
}
