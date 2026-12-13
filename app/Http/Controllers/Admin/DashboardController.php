<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\Room;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => [
                'rooms' => [
                    'total' => Room::count(),
                    'active' => Room::where('is_active', true)->count(),
                    'inactive' => Room::where('is_active', false)->count(),
                ],
                'reservations' => [
                    'total' => Reservation::count(),
                    'pending' => Reservation::where('status', 'pending')->count(),
                    'confirmed' => Reservation::where('status', 'confirmed')->count(),
                    'cancelled' => Reservation::where('status', 'cancelled')->count(),
                ],
            ],
        ]);
    }
}
