<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StaffController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): JsonResponse
    {
        $staff = User::query()->where('role', 'receptionist')->select([
            'id',
            'name',
            'email',
            'role',
            'is_active',
            'created_at',
        ])->latest()->paginate(10);
        return response()->json([
            'success' => true,
            'message' => 'Staff retrieved successfully.',
            'data' => $staff,
        ], 200);
    }
    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
        $staff = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => 'receptionist',
            'is_active' => true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Staff created successfully.',
            'data' => [
                'id' => $staff->id,
                'name' => $staff->name,
                'email' => $staff->email,
                'role' => $staff->role,
                'is_active' => $staff->is_active,
                'created_at' => $staff->created_at
            ],
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id): JsonResponse
    {
        $staff = User::where('id', $id)
            ->where('role', 'receptionist')->first();
        if (!$staff) {
            return response()->json([
                'success' => false,
                'message' => 'Staff not found',
            ], 404);
        }
        return response()->json([
            'success' => true,
            'message' => 'Staff retrieved successfully.',
            'data' => [
                'id' => $staff->id,
                'name' => $staff->name,
                'email' => $staff->email,
                'role' => $staff->role,
                'is_active' => $staff->is_active,
                'created_at' => $staff->created_at,
            ]
        ], 200);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $staff = User::where('id', $id)
            ->where('role', 'receptionist')->first();
        if (!$staff) {
            return response()->json([
                'success' => false,
                'message' => 'Staff not found.',
            ], 404);
        }

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => [
                'sometimes',
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($staff->id),
            ],

        ]);
        if (empty($validated)) {
            return response()->json([
                'success' => false,
                'message' => 'Please provide at least one field to update.',
            ], 422);
        }
        $staff->update($validated);
        return response()->json([
            'success' => true,
            'message' => 'Staff updated successfully.',
            'data' => [
                'id' => $staff->id,
                'name' => $staff->name,
                'email' => $staff->email,
                'role' => $staff->role,
                'is_active' => $staff->is_active,
                'created_at' => $staff->created_at,
            ],
        ], 200);
    }
    public function updateStatus(Request $request, string $id): JsonResponse
    {
        $staff = User::where('id', $id)
            ->where('role', 'receptionist')->first();
        if (!$staff) {
            return response()->json([
                'success' => false,
                'message' => 'Staff not found.',
            ], 404);
        }
        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $staff->update([
            'is_active' => $validated['is_active'],
        ]);

        if (!$staff->is_active) {
            $staff->tokens()->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'Staff status updated successfully.',
            'data' => [
                'id' => $staff->id,
                'name' => $staff->name,
                'email' => $staff->email,
                'is_active' => $staff->is_active,
            ],
        ], 200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
