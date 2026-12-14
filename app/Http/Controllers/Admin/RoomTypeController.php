<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RoomType;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Database\QueryException;

class RoomTypeController extends Controller
{ 
    public function index(Request $request)
    {
        $request->validate([
            'search' => 'nullable|string|max:255',
            'status' => [
                'nullable',
                Rule::in(['active', 'inactive'])
            ],
            'capacity' => 'nullable|integer|min:1',
            'min_rate' => 'nullable|numeric|min:0',
            'max_rate' => 'nullable|numeric|min:0',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $query = RoomType::withCount('rooms');
 
        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%");
            });
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('capacity')) {
            $query->where('capacity', $request->capacity);
        }

        if ($request->filled('min_rate')) {
            $query->where(
                'base_nightly_rate',
                '>=',
                $request->min_rate
            );
        }

        if ($request->filled('max_rate')) {
            $query->where(
                'base_nightly_rate',
                '<=',
                $request->max_rate
            );
        }

        $roomTypes = $query
            ->latest()
            ->paginate($request->input('per_page', 10))
            ->withQueryString();

        return response()->json([
            'success' => true,
            'message' => 'Room types retrieved successfully',
            'data' => $roomTypes
        ], 200);
    }


    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:room_types,code',
            'capacity' => 'required|integer|min:1|max:255',
            'base_nightly_rate' => 'required|numeric|min:0',
            'description' => 'nullable|string',
            'facilities' => 'nullable|array',
            'facilities.*' => 'string|max:255',
            'image' => 'nullable|string|max:255',
            'status' => [
                'sometimes',
                Rule::in(['active', 'inactive'])
            ],
        ]);

        $roomType = RoomType::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Room type created successfully',
            'data' => $roomType
        ], 201);
    }

    public function show($id)
    {
        $roomType = RoomType::with('rooms')->find($id);

        if (!$roomType) {
            return response()->json([
                'success' => false,
                'message' => 'Room type not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Room type retrieved successfully',
            'data' => $roomType
        ], 200);
    }

    public function update(Request $request, $id)
    {
        $roomType = RoomType::find($id);

        if (!$roomType) {
            return response()->json([
                'success' => false,
                'message' => 'Room type not found'
            ], 404);
        }

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',

            'code' => [
                'sometimes',
                'required',
                'string',
                'max:50',
                Rule::unique('room_types', 'code')->ignore($roomType->id),
            ],

            'capacity' => 'sometimes|required|integer|min:1|max:255',

            'base_nightly_rate' => 'sometimes|required|numeric|min:0',

            'description' => 'sometimes|nullable|string',

            'facilities' => 'sometimes|nullable|array',
            'facilities.*' => 'string|max:255',

            'image' => 'sometimes|nullable|string|max:255',

            'status' => [
                'sometimes',
                'required',
                Rule::in(['active', 'inactive'])
            ],
        ]);

        $roomType->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Room type updated successfully',
            'data' => $roomType->fresh()->loadCount('rooms')
        ], 200);
    }


    public function destroy($id)
    {
        $roomType = RoomType::find($id);

        if (!$roomType) {
            return response()->json([
                'success' => false,
                'message' => 'Room type not found'
            ], 404);
        }

        try {
            $roomType->delete();

            return response()->json([
                'success' => true,
                'message' => 'Room type deleted successfully'
            ], 200);

        } catch (QueryException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete this room type because rooms are using it.'
            ], 409);
        }
    }
}
