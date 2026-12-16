<?php

namespace Tests\Feature\Admin;

use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoomManagementApiTest extends TestCase
 {
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    public function test_an_admin_can_create_list_view_update_change_status_and_delete_a_room(): void
    {
        $admin = $this->admin();

        $created = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/rooms', [
            'number' => '101', 'type' => 'standard', 'capacity' => 2, 'price_per_night' => 80,
        ])->assertCreated()->assertJsonPath('data.number', '101');

        $roomId = $created->json('data.id');

        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/rooms')->assertOk()->assertJsonCount(1, 'data');
        $this->actingAs($admin, 'sanctum')->getJson("/api/admin/rooms/{$roomId}")->assertOk()->assertJsonPath('data.id', $roomId);
        $this->actingAs($admin, 'sanctum')->putJson("/api/admin/rooms/{$roomId}", ['capacity' => 3])->assertOk()->assertJsonPath('data.capacity', 3);
        $this->actingAs($admin, 'sanctum')->patchJson("/api/admin/rooms/{$roomId}/status", ['is_active' => false])->assertOk()->assertJsonPath('data.is_active', false);
        $this->actingAs($admin, 'sanctum')->deleteJson("/api/admin/rooms/{$roomId}")->assertOk();

        $this->assertDatabaseMissing('rooms', ['id' => $roomId]);
    }

    public function test_a_non_admin_cannot_manage_rooms(): void
    {
        $user = User::factory()->create(['role' => 'guest']);

        $this->actingAs($user, 'sanctum')->getJson('/api/admin/rooms')->assertForbidden();
    }

    public function test_room_data_is_validated(): void
    {
        $this->actingAs($this->admin(), 'sanctum')->postJson('/api/admin/rooms', [
            'number' => '', 'type' => '', 'capacity' => 0, 'price_per_night' => -1,
        ])->assertUnprocessable()->assertJsonValidationErrors(['number', 'type', 'capacity', 'price_per_night']);
    }

    public function test_an_admin_can_view_dashboard_totals(): void
    {
        $admin = $this->admin();
        $active = Room::create(['number' => '201', 'type' => 'suite', 'capacity' => 4, 'price_per_night' => 150]);
        Room::create(['number' => '202', 'type' => 'standard', 'capacity' => 2, 'price_per_night' => 80, 'is_active' => false]);
        Reservation::create(['room_id' => $active->id, 'check_in_date' => '2030-06-10', 'check_out_date' => '2030-06-12', 'status' => 'confirmed']);

        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('data.rooms.total', 2)
            ->assertJsonPath('data.rooms.active', 1)
            ->assertJsonPath('data.reservations.confirmed', 1);
    }
}
