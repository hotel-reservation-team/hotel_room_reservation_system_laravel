<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    private const RECENT_BOOKINGS_LIMIT = 10;

    public function index()
    {
        return response()->json([
            'message' => 'Dashboard data retrieved successfully',
            'data' => [
                'total_rooms' => $this->totalRooms(),
                'available_rooms' => $this->availableRooms(),
                'total_bookings' => $this->totalBookings(),
                'recent_bookings' => $this->recentBookings(),
            ],
        ]);
    }

    private function totalRooms(): int
    {
        return Schema::hasTable('rooms') ? DB::table('rooms')->count() : 0;
    }

    private function availableRooms(): int
    {
        if (! Schema::hasTable('rooms')) {
            return 0;
        }

        $rooms = DB::table('rooms');

        return Schema::hasColumn('rooms', 'status')
            ? $rooms->whereRaw('LOWER(status) = ?', ['available'])->count()
            : 0;
    }

    private function totalBookings(): int
    {
        return Schema::hasTable('reservations') ? DB::table('reservations')->count() : 0;
    }

    private function recentBookings(): array
    {
        if (! Schema::hasTable('reservations')) {
            return [];
        }

        $bookings = DB::table('reservations');

        if (Schema::hasColumn('reservations', 'created_at')) {
            $bookings->orderByDesc('created_at');
        } elseif (Schema::hasColumn('reservations', 'id')) {
            $bookings->orderByDesc('id');
        }

        return $bookings->limit(self::RECENT_BOOKINGS_LIMIT)->get()->toArray();
    }
}
