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
        $recentBookings = Reservation::query()
            ->with(['room.roomType'])
            ->latest()
            ->limit(10)
            ->get()
            ->map(fn (Reservation $reservation) => [
                'id' => $reservation->id,
                'status' => $reservation->status,
                'check_in_date' => $reservation->check_in_date?->format('Y-m-d'),
                'check_out_date' => $reservation->check_out_date?->format('Y-m-d'),
                'created_at' => $reservation->created_at?->toISOString(),
                'room' => [
                    'id' => $reservation->room->id,
                    'room_number' => $reservation->room->room_number,
                    'room_type' => $reservation->room->roomType->name,
                ],
            ]);

        return response()->json([
            'data' => [
                'total_rooms' => Room::count(),
                'available_rooms' => Room::query()
                    ->where('status', 'available')
                    ->where('housekeeping_status', 'ready')
                    ->count(),
                'total_bookings' => Reservation::whereIn('status', ['pending', 'confirmed'])->count(),
                'recent_bookings' => $recentBookings,
                'rooms' => [
                    'total' => Room::count(),
                    'active' => Room::where('status', 'available')->count(),
                    'inactive' => Room::whereIn('status', ['occupied', 'maintenance'])->count(),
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
