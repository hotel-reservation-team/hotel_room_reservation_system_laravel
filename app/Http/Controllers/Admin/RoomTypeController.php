<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RoomType;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class RoomTypeController extends Controller
{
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

        // Remove image from validated data.
        unset($validated['image']);

        // Upload image to storage/app/public/room-types
        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')
                ->store('room-types', 'public');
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

        if (! $roomType) {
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

        if (! $roomType) {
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

            'image' => Rule::when(
                $request->hasFile('image'),
                ['sometimes', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
                [
                    'sometimes',
                    'nullable',
                    function ($attribute, $value, $fail) use ($roomType) {
                        $currentImageUrl = $roomType->image
                            ? Storage::disk('public')->url($roomType->image)
                            : null;

                        $submittedImageUrl = is_string($value)
                            ? parse_url($value, PHP_URL_PATH)
                            : null;

                        if (
                            $value !== null &&
                            $value !== $roomType->image &&
                            $submittedImageUrl !== $currentImageUrl
                        ) {
                            $fail('The image field must be an image file or the current image.');
                        }
                    },
                ]
            ),

            'remove_image' => 'sometimes|boolean',

            'status' => [
                'sometimes',
                'required',
                Rule::in(['active', 'inactive']),
            ],
        ]);

        // Keep the old image path.
        $oldImage = $roomType->image;

        // Remove file-related fields from normal update data.
        unset($validated['image'], $validated['remove_image']);

        // Upload a new image if provided.
        if ($request->hasFile('image')) {

            $newImage = $request->file('image')
                ->store('room-types', 'public');

            $validated['image'] = $newImage;
        }

        // Remove the existing image if requested.
        elseif ($request->boolean('remove_image')) {
            $validated['image'] = null;
        }

        $roomType->update($validated);

        // Delete old image only after the database update.
        if (
            $oldImage &&
            (
                $request->hasFile('image') ||
                $request->boolean('remove_image')
            )
        ) {
            Storage::disk('public')->delete($oldImage);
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

        if (! $roomType) {
            return response()->json([
                'success' => false,
                'message' => 'Room type not found',
            ], 404);
        }

        try {
            $image = $roomType->image;

            $roomType->delete();

            // Delete image after successful database deletion.
            if ($image) {
                Storage::disk('public')->delete($image);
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
