<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminDashboardApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_retrieve_dashboard_data(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $type = RoomType::create([
            'name' => 'Standard',
            'code' => 'STD',
            'capacity' => 2,
            'base_nightly_rate' => 80,
            'status' => 'active',
        ]);

        $available = Room::create([
            'room_type_id' => $type->id,
            'room_number' => '101',
            'floor' => 1,
        ]);
        Room::create([
            'room_type_id' => $type->id,
            'room_number' => '102',
            'floor' => 1,
            'status' => 'occupied',
        ]);
        Reservation::create([
            'room_id' => $available->id,
            'check_in_date' => '2030-06-10',
            'check_out_date' => '2030-06-12',
            'status' => 'confirmed',
        ]);

        Sanctum::actingAs($admin);

        $this->getJson('/api/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('data.total_rooms', 2)
            ->assertJsonPath('data.available_rooms', 1)
            ->assertJsonPath('data.total_bookings', 1)
            ->assertJsonPath('data.recent_bookings.0.room.room_number', '101');
    }

    public function test_non_admin_cannot_retrieve_dashboard_data(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'staff', 'is_active' => true]));

        $this->getJson('/api/admin/dashboard')
            ->assertForbidden()
            ->assertJson(['message' => 'Forbidden. Admin access is required.']);
    }

    public function test_guest_cannot_retrieve_dashboard_data(): void
    {
        $this->getJson('/api/admin/dashboard')->assertUnauthorized();
    }
}
