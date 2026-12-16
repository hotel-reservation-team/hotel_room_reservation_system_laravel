<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RoomType;
use Cloudinary\Cloudinary;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RoomTypeController extends Controller
{
    /**
     * Connect to Cloudinary.
     */
    private function cloudinary()
{
    return new Cloudinary(
        config('services.cloudinary.team_1')
    );
}

    // return new Cloudinary([
    //     'cloud' => [
    //         'cloud_name' => config('zzby4w9u'),
    //         'api_key' => config('694487652217498'),
    //         'api_secret' => config('2sAPFi3cFy2KGD-QmPIUQo0inHU'),
    //     ],
    // ]);

    /**
     * Display all room types with search, filters and pagination.
     */
    public function index(Request $request)
    {
        $request->validate([
            'search' => 'nullable|string|max:255',
            'status' => [
                'nullable',
                Rule::in(['active', 'inactive']),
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
            'data' => $roomTypes,
        ], 200);
    }

    /**
     * Create a new room type.
     */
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
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:10240',
            'status' => [
                'sometimes',
                Rule::in(['active', 'inactive']),
            ],
        ]);

        unset($validated['image']);

        // Upload image to Cloudinary.
        if ($request->hasFile('image')) {

            $upload = $this->cloudinary()
                ->uploadApi()
                ->upload(
                    $request->file('image')->getRealPath(),
                    [
                        'folder' => 'hotel/room-types',
                    ]
                );

            $validated['image_url'] = $upload['secure_url'];
            $validated['image_public_id'] = $upload['public_id'];
        }

        $roomType = RoomType::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Room type created successfully',
            'data' => $roomType,
        ], 201);
    }

    /**
     * Display one room type.
     */
    public function show($id)
    {
        $roomType = RoomType::with('rooms')
            ->withCount('rooms')
            ->find($id);

        if (!$roomType) {
            return response()->json([
                'success' => false,
                'message' => 'Room type not found',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Room type retrieved successfully',
            'data' => $roomType,
        ], 200);
    }

    /**
     * Update an existing room type.
     */
    public function update(Request $request, $id)
    {
        $roomType = RoomType::find($id);

        if (!$roomType) {
            return response()->json([
                'success' => false,
                'message' => 'Room type not found',
            ], 404);
        }

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',

            'code' => [
                'sometimes',
                'required',
                'string',
                'max:50',
                Rule::unique('room_types', 'code')
                    ->ignore($roomType->id),
            ],

            'capacity' => 'sometimes|required|integer|min:1|max:255',

            'base_nightly_rate' => 'sometimes|required|numeric|min:0',

            'description' => 'sometimes|nullable|string',

            'facilities' => 'sometimes|nullable|array',
            'facilities.*' => 'string|max:255',

            'image' => 'sometimes|nullable|image|mimes:jpg,jpeg,png,webp|max:10240',

            'remove_image' => 'sometimes|boolean',

            'status' => [
                'sometimes',
                'required',
                Rule::in(['active', 'inactive']),
            ],
        ]);

        $oldPublicId = $roomType->image_public_id;

        unset($validated['image'], $validated['remove_image']);

        $newPublicId = null;

        // Upload new image.
        if ($request->hasFile('image')) {

            $upload = $this->cloudinary()
                ->uploadApi()
                ->upload(
                    $request->file('image')->getRealPath(),
                    [
                        'folder' => 'hotel/room-types',
                    ]
                );

            $validated['image_url'] = $upload['secure_url'];
            $validated['image_public_id'] = $upload['public_id'];

            $newPublicId = $upload['public_id'];
        }

        // Remove existing image.
        elseif ($request->boolean('remove_image')) {

            $validated['image_url'] = null;
            $validated['image_public_id'] = null;
        }

        try {

            $roomType->update($validated);

        } catch (\Throwable $e) {

            // Clean up newly uploaded image if database update fails.
            if ($newPublicId) {
                $this->cloudinary()
                    ->uploadApi()
                    ->destroy($newPublicId);
            }

            throw $e;
        }

        // Delete old image after successful database update.
        if (
            $oldPublicId &&
            ($newPublicId || $request->boolean('remove_image'))
        ) {
            $this->cloudinary()
                ->uploadApi()
                ->destroy($oldPublicId);
        }

        return response()->json([
            'success' => true,
            'message' => 'Room type updated successfully',
            'data' => $roomType->fresh()->loadCount('rooms'),
        ], 200);
    }

    /**
     * Delete a room type.
     */
    public function destroy($id)
    {
        $roomType = RoomType::find($id);

        if (!$roomType) {
            return response()->json([
                'success' => false,
                'message' => 'Room type not found',
            ], 404);
        }

        try {

            $publicId = $roomType->image_public_id;

            $roomType->delete();

            // Delete image from Cloudinary.
            if ($publicId) {
                $this->cloudinary()
                    ->uploadApi()
                    ->destroy($publicId);
            }

            return response()->json([
                'success' => true,
                'message' => 'Room type deleted successfully',
            ], 200);

        } catch (QueryException $e) {

            return response()->json([
                'success' => false,
                'message' => 'Cannot delete this room type because rooms are using it.',
            ], 409);
        }
    }
}
